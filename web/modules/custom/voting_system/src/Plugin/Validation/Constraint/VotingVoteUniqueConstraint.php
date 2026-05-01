<?php

namespace Drupal\voting_system\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraint;
use Drupal\Core\Validation\Attribute\Constraint as ConstraintAttribute;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Checks that the user has not voted for the same question before.
 */
#[ConstraintAttribute(
  id: 'VotingVoteUnique',
  label: new TranslatableMarkup('Voting vote unique constraint'),
  type: 'entity:voting_vote'
)]
class VotingVoteUniqueConstraint extends Constraint {

  public $message = 'You have already voted for this question.';

}
