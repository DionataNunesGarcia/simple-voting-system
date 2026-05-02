<?php

namespace Drupal\voting_system\Repository;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Repository class for fetching voting results from the database.
 */
class VotingResultsRepository {

  /**
   * Constructs the repository.
   */
  public function __construct(
    protected Connection $database,
    protected EntityTypeManagerInterface $entityTypeManager
  ) {}

  /**
   * Retrieves the voting results for a specific question.
   *
   * @param int $question_id
   *   The question ID.
   *
   * @return array
   *   An array of results containing option_id, title, and total votes.
   */
  public function getResults(int $question_id): array {
    $options = $this->entityTypeManager->getStorage('voting_option')->loadByProperties(['question_id' => $question_id]);
    $option_titles = [];
    foreach ($options as $opt) {
      $option_titles[$opt->id()] = $opt->label();
    }

    $query = $this->database->select('voting_vote', 'vv');
    $query->fields('vv', ['option_id']);
    $query->condition('vv.question_id', $question_id);
    $query->addExpression('COUNT(vv.option_id)', 'total');
    $query->orderBy('total', 'DESC');
    $query->groupBy('vv.option_id');

    $db_results = $query->execute()->fetchAll();

    $results_data = [];
    foreach ($db_results as $row) {
      $results_data[] = [
        'option_id' => (int) $row->option_id,
        'title' => $option_titles[$row->option_id] ?? 'Unknown',
        'total' => (int) $row->total,
      ];
    }

    return $results_data;
  }

}
