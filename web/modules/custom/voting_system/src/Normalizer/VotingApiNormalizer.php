<?php

namespace Drupal\voting_system\Normalizer;

use Drupal\voting_system\Entity\VotingQuestion;
use Drupal\Core\File\FileUrlGeneratorInterface;

/**
 * Normalizes Voting entities into DTO arrays for the API responses.
 */
class VotingApiNormalizer {

  /**
   * Constructs the normalizer.
   */
  public function __construct(
    protected FileUrlGeneratorInterface $fileUrlGenerator
  ) {}

  /**
   * Normalizes a list of question entities.
   *
   * @param \Drupal\voting_system\Entity\VotingQuestion[] $questions
   *   The questions to normalize.
   * @param array $options_count_map
   *   An associative array mapping question ID to options count.
   *
   * @return array
   *   The normalized array.
   */
  public function normalizeQuestionList(array $questions, array $options_count_map): array {
    $data = [];
    foreach ($questions as $question) {
      $data[] = [
        'id' => (int) $question->id(),
        'title' => $question->get('title')->value,
        'options_count' => $options_count_map[$question->id()] ?? 0,
        'show_results' => (bool) $question->get('show_results')->value,
        'status' => (bool) $question->get('status')->value,
      ];
    }
    return $data;
  }

  /**
   * Normalizes a single question entity and its options.
   *
   * @param \Drupal\voting_system\Entity\VotingQuestion $question
   *   The question entity.
   * @param \Drupal\voting_system\Entity\VotingOption[] $options
   *   The options belonging to the question.
   * @param bool $has_voted
   *   Whether the current user has already voted.
   *
   * @return array
   *   The normalized array.
   */
  public function normalizeQuestion(VotingQuestion $question, array $options, bool $has_voted): array {
    $options_data = [];
    foreach ($options as $option) {
      $img_url = '';
      if (!$option->get('image')->isEmpty() && $option->get('image')->entity) {
        $img_url = $this->fileUrlGenerator->generateAbsoluteString($option->get('image')->entity->getFileUri());
      }
      $options_data[] = [
        'id' => (int) $option->id(),
        'title' => $option->get('title')->value,
        'description' => $option->get('description')->value,
        'image_url' => $img_url,
      ];
    }

    return [
      'id' => (int) $question->id(),
      'title' => $question->get('title')->value,
      'show_results' => (bool) $question->get('show_results')->value,
      'has_voted' => $has_voted,
      'options' => $options_data,
    ];
  }

}
