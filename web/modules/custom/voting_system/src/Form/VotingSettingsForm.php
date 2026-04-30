<?php

namespace Drupal\voting_system\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;

/**
 * Form controller for the Voting Question entity edit forms.
 */
class VotingQuestionForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\voting_system\Entity\VotingQuestion $entity */
    $form = parent::buildForm($form, $form_state);
    $entity = $this->entity;

    // Add the show_results field.
    $form['show_results'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show results after voting'),
      '#description' => $this->t('If checked, results will be displayed to the user after they vote.'),
      '#default_value' => $entity->get('show_results')->value,
      '#weight' => 0,
    ];

    // Options fieldset.
    $form['options_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'options-wrapper'],
      '#weight' => 10,
    ];

    $form['options_wrapper']['options'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Options'),
      '#tree' => TRUE,
      '#prefix' => '<div id="options-fieldset-wrapper">',
      '#suffix' => '</div>',
    ];

    // Get existing options for edit form or initialize for add form.
    $options_data = $form_state->get('options_data');
    if ($options_data === NULL) {
      if (!$entity->isNew()) {
        // Load existing options for this question.
        $option_storage = $this->entityTypeManager->getStorage('voting_option');
        $existing_options = $option_storage->loadByProperties(['question_id' => $entity->id()]);
        $options_data = [];
        foreach ($existing_options as $option) {
          $options_data[] = [
            'id' => $option->id(),
            'title' => $option->get('title')->value,
            'description' => $option->get('description')->value,
            // Add image handling if needed.
          ];
        }
      }
      // Ensure at least one empty option for new forms or if no options exist.
      if (empty($options_data)) {
        $options_data[] = [];
      }
      $form_state->set('options_data', $options_data);
    }

    foreach ($options_data as $delta => $option) {
      $form['options_wrapper']['options'][$delta] = [
        '#type' => 'details',
        '#title' => $this->t('Option @num', ['@num' => $delta + 1]),
        '#open' => TRUE,
      ];

      $form['options_wrapper']['options'][$delta]['title'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Title'),
        '#required' => TRUE,
        '#default_value' => $option['title'] ?? '',
      ];

      $form['options_wrapper']['options'][$delta]['description'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Description'),
        '#default_value' => $option['description'] ?? '',
      ];

      // Hidden field to store option ID for existing options.
      if (isset($option['id'])) {
        $form['options_wrapper']['options'][$delta]['id'] = [
          '#type' => 'hidden',
          '#value' => $option['id'],
        ];
      }
    }

    $form['options_wrapper']['add_option'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add option'),
      '#submit' => ['::addOption'],
      '#ajax' => [
        'callback' => '::ajaxCallback',
        'wrapper' => 'options-wrapper',
        'effect' => 'fade',
      ],
      '#limit_validation_errors' => [], // Prevent validation errors on add option.
    ];

    return $form;
  }

  /**
   * Ajax callback for adding options.
   */
  public function addOption(array &$form, FormStateInterface $form_state) {
    $options_data = $form_state->get('options_data');
    $options_data[] = []; // Add a new empty option.
    $form_state->set('options_data', $options_data);
    $form_state->setRebuild(TRUE);
  }

  /**
   * Ajax callback to replace the options wrapper.
   */
  public function ajaxCallback(array &$form, FormStateInterface $form_state) {
    return $form['options_wrapper'];
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\voting_system\Entity\VotingQuestion $entity */
    $entity = $this->getEntity();

    // Set the show_results value.
    $entity->set('show_results', $form_state->getValue('show_results'));

    $status = parent::save($form, $form_state);

    // Save options.
    $options_data = $form_state->getValue('options');
    $option_storage = $this->entityTypeManager->getStorage('voting_option');

    // First, delete options that were removed (if any).
    if (!$entity->isNew()) {
      $existing_option_ids = array_keys($option_storage->loadByProperties(['question_id' => $entity->id()]));
      $submitted_option_ids = [];
      foreach ($options_data as $option) {
        if (isset($option['id'])) {
          $submitted_option_ids[] = $option['id'];
        }
      }
      $options_to_delete = array_diff($existing_option_ids, $submitted_option_ids);
      if (!empty($options_to_delete)) {
        $option_storage->delete($option_storage->loadMultiple($options_to_delete));
      }
    }

    foreach ($options_data as $option_values) {
      if (isset($option_values['id']) && !empty($option_values['id'])) {
        // Update existing option.
        $option = $option_storage->load($option_values['id']);
        $option->set('title', $option_values['title']);
        $option->set('description', $option_values['description']);
        $option->save();
      }
      else {
        // Create new option.
        $option_storage->create([
          'question_id' => $entity->id(),
          'title' => $option_values['title'],
          'description' => $option_values['description'],
        ])->save();
      }
    }

    $this->messenger()->addStatus($this->t('Voting Question %label has been saved.', ['%label' => $entity->label()]));

    $form_state->setRedirect('entity.voting_question.collection');
    return $status;
  }

}
