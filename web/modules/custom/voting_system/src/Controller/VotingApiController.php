<?php

namespace Drupal\voting_system\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\voting_system\Service\VotingManager;
use Drupal\voting_system\Service\VotingValidator;
use Drupal\Core\Database\Connection;

class VotingApiController extends ControllerBase {

  public function __construct(
    protected VotingManager $manager,
    protected VotingValidator $validator,
    protected Connection $database
  ) {}

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('voting_system.manager'),
      $container->get('voting_system.validator'),
      $container->get('database')
    );
  }

  public function getQuestions() {
    $storage = $this->entityTypeManager()->getStorage('voting_question');
    $questions = $storage->loadByProperties(['status' => 1]);

    $data = [];

    foreach ($questions as $question) {
      $total_options = count($this->entityTypeManager()->getStorage('voting_option')->loadByProperties(['question_id' => $question->id()]));
      $data[] = [
        'id' => $question->id(),
        'title' => $question->get('title')->value,
        'options_count' => $total_options,
        'show_results' => $question->get('show_results')->value,
        'status' => $question->get('status')->value,
      ];
    }

    return new JsonResponse([
      'status' => 'success',
      'data' => $data,
    ]);
  }

  public function getQuestion($id) {

    $question = $this->entityTypeManager()
      ->getStorage('voting_question')
      ->load($id);

    if (!$question || !$question->get('status')->value) {
      return new JsonResponse([
        'status' => 'error',
        'message' => 'Question not found'
      ], 404);
    }

    $options = $this->entityTypeManager()
      ->getStorage('voting_option')
      ->loadByProperties(['question_id' => $id]);

    $options_data = [];

    foreach ($options as $option) {
      $img_url = '';
      if (!$option->get('image')->isEmpty() && $option->get('image')->entity) {
        $img_url = \Drupal::service('file_url_generator')->generateAbsoluteString($option->get('image')->entity->getFileUri());
      }
      $options_data[] = [
        'id' => $option->id(),
        'title' => $option->get('title')->value,
        'description' => $option->get('description')->value,
        'image_url' => $img_url,
      ];
    }

    return new JsonResponse([
      'status' => 'success',
      'data' => [
        'id' => $question->id(),
        'title' => $question->get('title')->value,
        'show_results' => (bool) $question->get('show_results')->value,
        'has_voted' => $this->validator->hasUserVoted($question->id()),
        'options' => $options_data,
      ],
    ]);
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
      ], 400);
    }

    try {
      $this->manager->registerVote(
        $question_id,
        $option_id,
        (int) $this->currentUser()->id(),
        $request->getClientIp()
      );
    } catch (\Exception $e) {
      return new JsonResponse([
        'status' => 'error',
        'message' => $e->getMessage()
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
      return new JsonResponse([
        'status' => 'error',
        'message' => 'Question not found'
      ], 404);
    }

    // Check if results should be shown for this question.
    if (!$question->get('show_results')->value) {
      return new JsonResponse([
        'status' => 'error',
        'message' => 'Results are not allowed to be displayed for this question'
      ], 403);
    }

    $options = $this->entityTypeManager()->getStorage('voting_option')->loadByProperties(['question_id' => $id]);
    $option_titles = [];
    foreach ($options as $opt) {
      $option_titles[$opt->id()] = $opt->label();
    }

    $connection = $this->database;

    $query = $connection->select('voting_vote', 'vv');
    $query->fields('vv', ['option_id']);
    $query->condition('vv.question_id', $id);
    $query->addExpression('COUNT(vv.option_id)', 'total');
    $query->groupBy('vv.option_id');

    $db_results = $query->execute()->fetchAll();

    $results_data = [];
    foreach ($db_results as $row) {
      $results_data[] = [
        'option_id' => $row->option_id,
        'title' => $option_titles[$row->option_id] ?? 'Unknown',
        'total' => (int) $row->total,
      ];
    }

    return new JsonResponse([
      'status' => 'success',
      'data' => $results_data,
    ]);
  }

}
