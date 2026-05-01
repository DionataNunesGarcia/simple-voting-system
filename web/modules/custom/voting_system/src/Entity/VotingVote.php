<?php

namespace Drupal\voting_system\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;

/**
 * Defines the Voting Vote entity.
 *
 * @ContentEntityType(
 *   id = "voting_vote",
 *   label = @Translation("Voting Vote"),
 *   base_table = "voting_vote",
 *   admin_permission = "administer voting system",
 *   entity_keys = {
 *     "id" = "id",
 *     "uuid" = "uuid",
 *   },
 *   constraints = {
 *     "VotingVoteUnique" = "Drupal\voting_system\Plugin\Validation\Constraint\VotingVoteUniqueConstraint"
 *   }
 * )
 */
class VotingVote extends ContentEntityBase {

  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {

    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['id'] = BaseFieldDefinition::create('integer')->setReadOnly(TRUE);
    $fields['uuid'] = BaseFieldDefinition::create('uuid')->setReadOnly(TRUE);

    $fields['question_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Question'))
      ->setSetting('target_type', 'voting_question')
      ->setRequired(TRUE);

    $fields['option_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Option'))
      ->setSetting('target_type', 'voting_option')
      ->setRequired(TRUE);

    $fields['user_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('User'))
      ->setSetting('target_type', 'user')
      ->setRequired(TRUE);

    $fields['ip_address'] = BaseFieldDefinition::create('string')
      ->setLabel(t('IP Address'))
      ->setRequired(TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(t('Created'))
      ->setDescription(t('The time that the vote was created.'));

    return $fields;
  }

}
