<?php

namespace Drupal\voting_system\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraint;

/**
 * Checks that the user has not voted for the same question before.
 *
 * @Constraint(
 *   id = "VotingVoteUnique",
 *   label = "Voting vote unique constraint",
 *   type = "entity:voting_vote"
 * )
 */
class VotingVoteUniqueConstraint extends Constraint {

  public $message = 'You have already voted for this question.';

}
