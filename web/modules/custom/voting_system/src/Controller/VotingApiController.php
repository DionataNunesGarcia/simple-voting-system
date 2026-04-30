<?php

namespace Drupal\voting_system\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\voting_system\Service\VotingManager;
use Drupal\voting_system\Service\VotingValidator;

class VotingApiController extends ControllerBase {

  protected $entityTypeManager;
  protected $manager;
  protected $validator;

  public function __construct(EntityTypeManagerInterface $entityTypeManager, VotingManager $manager, VotingValidator $validator) {
    $this->entityTypeManager = $entityTypeManager;
    $this->manager = $manager;
    $this->validator = $validator;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('voting_system.manager'),
      $container->get('voting_system.validator')
    );
  }

  public function getQuestions() {
    $storage = $this->entityTypeManager->getStorage('voting_question');
    $questions = $storage->loadMultiple();

    $data = [];

    foreach ($questions as $question) {
      $data[] = [
        'id' => $question->id(),
        'title' => $question->get('title')->value,
      ];
    }

    return new JsonResponse($data);
  }

  public function getQuestion($id) {

    $question = $this->entityTypeManager
      ->getStorage('voting_question')
      ->load($id);

    if (!$question) {
      return new JsonResponse(['error' => 'Not found'], 404);
    }

    $options = $this->entityTypeManager
      ->getStorage('voting_option')
      ->loadByProperties(['question_id' => $id]);

    $options_data = [];

    foreach ($options as $option) {
      $options_data[] = [
        'id' => $option->id(),
        'title' => $option->get('title')->value,
        'description' => $option->get('description')->value,
        // Add image URL if image field is properly handled.
      ];
    }

    return new JsonResponse([
      'id' => $question->id(),
      'title' => $question->get('title')->value,
      'options' => $options_data,
    ]);
  }

  public function vote(Request $request) {

    $data = json_decode($request->getContent(), TRUE);

    if (!isset($data['question_id']) || !isset($data['option_id'])) {
      return new JsonResponse(['error' => 'Missing question_id or option_id'], 400);
    }

    $question_id = $data['question_id'];
    $option_id = $data['option_id'];

    // Check if voting is generally enabled.
    $config = $this->config('voting_system.settings');
    if (!$config->get('enabled')) {
      return new JsonResponse(['error' => 'Voting system is currently disabled'], 403);
    }

    // Check if user has already voted for this question.
    if ($this->validator->hasUserVoted($question_id)) {
      return new JsonResponse(['error' => 'You have already voted for this question'], 400);
    }

    try {
      $this->manager->registerVote(
        $question_id,
        $option_id
      );
    } catch (\Exception $e) {
      return new JsonResponse(['error' => $e->getMessage()], 500);
    }

    return new JsonResponse(['status' => 'ok']);
  }

  public function results($id) {

    $question = $this->entityTypeManager
      ->getStorage('voting_question')
      ->load($id);

    if (!$question) {
      return new JsonResponse(['error' => 'Question not found'], 404);
    }

    // Check if results should be shown for this question.
    if (!$question->get('show_results')->value) {
      return new JsonResponse(['error' => 'Results are not allowed to be displayed for this question'], 403);
    }

    $connection = \Drupal::database();

    $query = $connection->select('voting_vote', 'v');
    $query->fields('v', ['option_id']);
    $query->condition('question_id', $id);
    $query->addExpression('COUNT(option_id)', 'total');
    $query->groupBy('option_id');

    $results = $query->execute()->fetchAll();

    return new JsonResponse($results);
  }

}
