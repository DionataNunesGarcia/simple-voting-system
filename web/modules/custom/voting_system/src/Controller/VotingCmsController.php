<?php

namespace Drupal\voting_system\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\voting_system\Entity\VotingQuestion;
use Drupal\voting_system\Service\VotingManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Handles voting pages inside the Drupal CMS.
 */
class VotingCmsController extends ControllerBase {

  public function __construct(
    protected VotingManager $manager,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('voting_system.manager'),
    );
  }

  /**
   * Route: GET /vote
   * Lists all active questions. The JS loads via API.
   */
  public function list(): array {
    return [
      '#theme'  => 'voting_list_page',
      '#cache'  => ['max-age' => 0],
      '#attached' => [
        'library' => ['voting_system/cms_app'],
      ],
    ];
  }

  /**
   * Route: GET /vote/{machine_name}
   */
  public function vote(int $question_id): array {

    if ($this->currentUser()->isAnonymous()) {
      return [
        '#markup' => $this->t('You must <a href=":login">log in</a> to vote.', [
          ':login' => '/user/login?destination=/vote/' . $question_id,
        ]),
      ];
    }

    if (!$this->config('voting_system.settings')->get('enabled')) {
      return [
        '#markup' => $this->t('Voting is currently disabled.')
      ];
    }

    $question = $this->entityTypeManager()
      ->getStorage('voting_question')
      ->load($question_id);

    if (!$question || !$question->get('status')->value) {
      return ['#markup' => $this->t('This question is not available.')];
    }

    return [
      '#theme'        => 'voting_question_page',
      '#question_id'  => $question_id,
      '#cache'        => ['max-age' => 0, 'contexts' => ['user']],
      '#attached' => [
        'library' => ['voting_system/cms_app'],
        'drupalSettings' => [
          'votingSystem' => [
            'questionId' => $question_id,
          ],
        ],
      ],
    ];
  }

}