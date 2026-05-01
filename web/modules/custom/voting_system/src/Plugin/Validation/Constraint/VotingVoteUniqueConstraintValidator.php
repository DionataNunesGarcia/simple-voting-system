<?php

namespace Drupal\voting_system\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;

/**
 * Validates the VotingVoteUnique constraint.
 */
class VotingVoteUniqueConstraintValidator extends ConstraintValidator implements ContainerInjectionInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * Constructs a new VotingVoteUniqueConstraintValidator.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountProxyInterface $current_user
   *   The current user.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, AccountProxyInterface $current_user) {
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('current_user')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $entity, Constraint $constraint): void {
    /** @var \Drupal\voting_system\Entity\VotingVote $entity */
    if (!isset($entity)) {
      return;
    }

    $question_id = $entity->get('question_id')->target_id;
    $user_id = $this->currentUser->id();

    // If the user is anonymous, we can't enforce uniqueness based on user_id.
    // In a real-world scenario, you might use IP address or session ID for anonymous users.
    if ($user_id == 0) {
      return;
    }

    $query = $this->entityTypeManager->getStorage('voting_vote')->getQuery()
      ->accessCheck(FALSE)
      ->condition('question_id', $question_id)
      ->condition('user_id', $user_id)
      ->range(0, 1);

    // Exclude the current entity from the query if it's being edited.
    if (!$entity->isNew()) {
      $query->condition('id', $entity->id(), '<>');
    }

    $result = $query->execute();

    if (!empty($result)) {
      $this->context->addViolation($constraint->message);
    }
  }

}
