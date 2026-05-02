<?php

namespace Drupal\voting_system\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\voting_system\Service\VotingManager;
use Drupal\voting_system\Service\VotingValidator;
use Drupal\voting_system\Repository\VotingResultsRepository;
use Drupal\voting_system\Normalizer\VotingApiNormalizer;
use Drupal\Core\Database\Connection;

class VotingApiController extends ControllerBase {

  public function __construct(
    protected VotingManager $manager,
    protected VotingValidator $validator,
    protected VotingResultsRepository $repository,
    protected VotingApiNormalizer $normalizer,
    protected Connection $database,
    protected FloodInterface $flood,
    protected LoggerChannelFactoryInterface $logger,
  ) {}

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('voting_system.manager'),
      $container->get('voting_system.validator'),
      $container->get('voting_system.repository.results'),
      $container->get('voting_system.normalizer.api'),
      $container->get('database')
    );
  }

  public function getQuestions() {
    $storage = $this->entityTypeManager()->getStorage('voting_question');
    $questions = $storage->loadByProperties(['status' => 1]);

    $cache_metadata = new CacheableMetadata();
    $cache_metadata->addCacheTags(['voting_question_list', 'voting_option_list']);

    $query = $this->database->select('voting_option', 'vo');
    $query->fields('vo', ['question_id']);
    $query->groupBy('vo.question_id');
    $query->addExpression('COUNT(*)', 'total');
    $options_count_map = $query->execute()->fetchAllKeyed();

    foreach ($questions as $question) {
      $cache_metadata->addCacheableDependency($question);
    }

    $data = $this->normalizer->normalizeQuestionList($questions, $options_count_map);

    $response = new CacheableJsonResponse([
      'status' => 'success',
      'data' => $data,
    ]);
    $response->addCacheableDependency($cache_metadata);

    return $response;
  }

  public function getQuestion($id) {

    $question = $this->entityTypeManager()
      ->getStorage('voting_question')
      ->load($id);

    if (!$question || !$question->get('status')->value) {
      $response = new CacheableJsonResponse([
        'status' => 'error',
        'message' => 'Question not found'
      ], 404);
      if ($question) {
        $response->addCacheableDependency($question);
      }
      return $response;
    }

    $options = $this->entityTypeManager()
      ->getStorage('voting_option')
      ->loadByProperties(['question_id' => $id]);

    $cache_metadata = new CacheableMetadata();
    $cache_metadata->addCacheableDependency($question);
    $cache_metadata->addCacheTags(['voting_option_list']);
    $cache_metadata->addCacheContexts(['user', 'session', 'ip']);

    foreach ($options as $option) {
      $cache_metadata->addCacheableDependency($option);
      if (!$option->get('image')->isEmpty() && $option->get('image')->entity) {
        $cache_metadata->addCacheableDependency($option->get('image')->entity);
      }
    }

    $has_voted = $this->validator->hasUserVoted($question->id());
    $data = $this->normalizer->normalizeQuestion($question, $options, $has_voted);

    $response = new CacheableJsonResponse([
      'status' => 'success',
      'data' => $data,
    ]);
    $response->addCacheableDependency($cache_metadata);

    return $response;
  }

  public function vote(Request $request) {

    $data = json_decode($request->getContent(), TRUE);

    if (!isset($data['question_id']) || !isset($data['option_id'])) {
      return new JsonResponse([
        'status' => 'error',
        'message' => 'Missing question_id or option_id'
      ], 400);
    }

    $question_id = $data['question_id'];
    $option_id = $data['option_id'];

    $client_ip = $request->getClientIp();

    // Flood control: Limit of 5 attempts per IP every 1 minute (60 seconds).
    if (!$this->flood->isAllowed('voting_system.vote', 5, 60, $client_ip)) {
      $this->logger->warning('Flood control bloqueou múltiplas tentativas de voto do IP @ip.', [
        '@ip' => $client_ip,
      ]);
      return new JsonResponse([
        'status' => 'error',
        'message' => 'You are voting too fast. Please wait a minute.'
      ], 429);
    }

    // Check if voting is generally enabled.
    $config = $this->config('voting_system.settings');
    if (!$config->get('enabled')) {
      return new JsonResponse([
        'status' => 'error',
        'message' => 'Voting system is currently disabled'
      ], 403);
    }

    // Check if user has already voted for this question.
    if ($this->validator->hasUserVoted($question_id)) {
      return new JsonResponse([
        'status' => 'error',
        'message' => 'You have already voted for this question'
      ], 409);
    }

    // Validate if the option actually belongs to the question!
    $option = $this->entityTypeManager()->getStorage('voting_option')->load($option_id);
    if (!$option || $option->get('question_id')->target_id != $question_id) {
      return new JsonResponse([
        'status' => 'error',
        'message' => 'Invalid option for this question.'
      ], 400);
    }

    try {
      $this->manager->registerVote(
        $question_id,
        $option_id,
        (int) $this->currentUser()->id(),
        $client_ip
      );
      
      // Register action in Flood Control
      $this->flood->register('voting_system.vote', 60, $client_ip);

      // Success log
      $this->logger->info('Voto registrado com sucesso na pergunta @q pelo IP @ip.', [
        '@q' => $question_id,
        '@ip' => $client_ip,
      ]);

    } catch (\Exception $e) {
      // Structured error log
      $this->logger->error('Falha crítica ao registrar voto: @msg', [
        '@msg' => $e->getMessage()
      ]);
      
      return new JsonResponse([
        'status' => 'error',
        'message' => 'An internal error occurred. Please try again later.'
      ], 500);
    }

    return new JsonResponse([
      'status' => 'success',
      'message' => 'Vote registered successfully'
    ]);
  }

  public function results($id) {

    $question = $this->entityTypeManager()
      ->getStorage('voting_question')
      ->load($id);

    if (!$question || !$question->get('status')->value) {
      $response = new CacheableJsonResponse([
        'status' => 'error',
        'message' => 'Question not found'
      ], 404);
      if ($question) {
        $response->addCacheableDependency($question);
      }
      return $response;
    }

    // Check if results should be shown for this question.
    if (!$question->get('show_results')->value) {
      $response = new CacheableJsonResponse([
        'status' => 'error',
        'message' => 'Results are not allowed to be displayed for this question'
      ], 403);
      $response->addCacheableDependency($question);
      return $response;
    }

    $results_data = $this->repository->getResults($id);

    $response = new CacheableJsonResponse([
      'status' => 'success',
      'data' => $results_data,
    ]);

    $cache_metadata = new CacheableMetadata();
    $cache_metadata->addCacheableDependency($question);
    $cache_metadata->addCacheTags(['voting_question:' . $id . ':results']);
    $response->addCacheableDependency($cache_metadata);

    return $response;
  }

}
