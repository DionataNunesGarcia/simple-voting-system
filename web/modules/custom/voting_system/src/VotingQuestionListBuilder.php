<?php

namespace Drupal\voting_system;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;

/**
 * Defines a class to build a listing of Voting Question entities.
 *
 * @ingroup voting_system
 */
class VotingQuestionListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader() {
    $header['id'] = $this->t('ID');
    $header['title'] = $this->t('Title');
    $header['status'] = $this->t('Status');
    $header['show_results'] = $this->t('Show Results');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity) {
    /** @var \Drupal\voting_system\Entity\VotingQuestion $entity */
    $row['id'] = $entity->id();
    $label = $entity->label() ?? $this->t('Untitled');
    $row['title'] = $entity->toLink($label, 'edit-form');
    $row['status'] = $entity->get('status')->value ? $this->t('Enabled') : $this->t('Disabled');
    $row['show_results'] = $entity->get('show_results')->value ? $this->t('Yes') : $this->t('No');
    return $row + parent::buildRow($entity);
  }

}
