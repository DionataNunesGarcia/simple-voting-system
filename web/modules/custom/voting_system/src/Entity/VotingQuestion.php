<?php

namespace Drupal\voting_system\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines the Voting Question entity.
 */
#[ContentEntityType(
  id: 'voting_question',
  label: new TranslatableMarkup('Voting Question'),
  base_table: 'voting_question',
  admin_permission: 'administer voting system',
  handlers: [
    'access' => 'Drupal\voting_system\Access\VotingAccessControlHandler',
    'list_builder' => 'Drupal\voting_system\VotingQuestionListBuilder',
    'form' => [
      'default' => 'Drupal\voting_system\Form\VotingQuestionForm',
      'add' => 'Drupal\voting_system\Form\VotingQuestionForm',
      'edit' => 'Drupal\voting_system\Form\VotingQuestionForm',
      'delete' => 'Drupal\Core\Entity\ContentEntityDeleteForm',
    ],
  ],
  links: [
    'canonical' => '/admin/voting/question/{voting_question}',
    'add-form' => '/admin/voting/question/add',
    'edit-form' => '/admin/voting/question/{voting_question}/edit',
    'delete-form' => '/admin/voting/question/{voting_question}/delete',
    'collection' => '/admin/voting/questions',
  ],
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'title',
  ]
)]
class VotingQuestion extends ContentEntityBase {

  use EntityChangedTrait;

  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {

    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['id'] = BaseFieldDefinition::create('integer')
      ->setLabel(t('ID'))
      ->setReadOnly(TRUE);

    $fields['uuid'] = BaseFieldDefinition::create('uuid')
      ->setReadOnly(TRUE);

    $fields['title'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Question'))
      ->setRequired(TRUE)
      ->setSettings(['max_length' => 255]);

    $fields['show_results'] = BaseFieldDefinition::create('boolean')
      ->setLabel(t('Show results after voting'))
      ->setDefaultValue(TRUE);

    $fields['status'] = BaseFieldDefinition::create('boolean')
      ->setLabel(t('Enabled'))
      ->setDefaultValue(TRUE);

    $fields['created'] = BaseFieldDefinition::create('created');

    $fields['changed'] = BaseFieldDefinition::create('changed');

    return $fields;
  }

}