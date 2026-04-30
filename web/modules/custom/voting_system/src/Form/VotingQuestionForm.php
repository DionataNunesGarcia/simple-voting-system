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
    $form["title"] = [
      "#type" => "textfield",
      "#title" => $this->t("Question"),
      "#required" => TRUE,
      "#default_value" => $entity->label() ?? "",
      "#weight" => -10,
    ];

    $form["status"] = [
      "#type" => "checkbox",
      "#title" => $this->t("Status"),
      "#description" => $this->t("If checked, the question will be active."),
      "#default_value" => $entity->get("status")->value,
      "#weight" => 0,
    ];

    // Add the show_results field.
    $form["show_results"] = [
      "#type" => "checkbox",
      "#title" => $this->t("Show results after voting"),
      "#description" => $this->t("If checked, results will be displayed to the user after they vote."),
      "#default_value" => $entity->get("show_results")->value,
      "#weight" => 0,
    ];

    // Options fieldset.
    $form["options_wrapper"] = [
      "#type" => "container",
      "#attributes" => ["id" => "options-wrapper"],
      "#weight" => 10,
    ];

    $form["options_wrapper"]["options"] = [
      "#type" => "fieldset",
      "#title" => $this->t("Options"),
      "#tree" => TRUE,
      "#prefix" => "<div id=\"options-fieldset-wrapper\">",
      "#suffix" => "</div>",
    ];

    // Get existing options for edit form or initialize for add form.
    $options_data = $form_state->get("options_data");
    if ($options_data === NULL) {
      if (!$entity->isNew()) {
        // Load existing options for this question.
        $option_storage = $this->entityTypeManager->getStorage("voting_option");
        $existing_options = $option_storage->loadByProperties(["question_id" => $entity->id()]);
        $options_data = [];
        foreach ($existing_options as $option) {
          $options_data[] = [
            "id" => $option->id(),
            "title" => $option->get("title")->value,
            "description" => $option->get("description")->value,
            "image" => $option->get("image")->target_id, // Get FID for existing image.
          ];
        }
      }
      // Ensure at least one empty option for new forms or if no options exist.
      if (empty($options_data)) {
        $options_data[] = [];
      }
      $form_state->set("options_data", $options_data);
    }

    foreach ($options_data as $delta => $option) {
      $form["options_wrapper"]["options"][$delta] = [
        "#type" => "details",
        "#title" => $this->t("Option @num", ["@num" => $delta + 1]),
        "#open" => TRUE,
      ];

      $form["options_wrapper"]["options"][$delta]["title"] = [
        "#type" => "textfield",
        "#title" => $this->t("Title"),
        "#required" => TRUE,
        "#default_value" => $option["title"] ?? "",
      ];

      $form["options_wrapper"]["options"][$delta]["description"] = [
        "#type" => "textarea",
        "#title" => $this->t("Description"),
        "#default_value" => $option["description"] ?? "",
      ];

      $form["options_wrapper"]["options"][$delta]["image"] = [
        "#type" => "managed_file",
        "#title" => $this->t("Image"),
        "#upload_location" => "public://voting_options",
        "#default_value" => isset($option["image"]) && $option["image"] ? [$option["image"]] : [],
        "#upload_validators" => [
          "FileIsImage" => [],
          "FileExtension" => ["extensions" => "png gif jpg jpeg"],
          "FileSizeLimit" => ["fileLimit" => 2 * 1024 * 1024], // Max 2MB.
        ],
      ];

      // Hidden field to store option ID for existing options.
      if (isset($option["id"])) {
        $form["options_wrapper"]["options"][$delta]["id"] = [
          "#type" => "hidden",
          "#value" => $option["id"],
        ];
      }
    }

    $form["options_wrapper"]["add_option"] = [
      "#type" => "submit",
      "#value" => $this->t("Add option"),
      "#submit" => ["::addOption"],
      "#ajax" => [
        "callback" => "::ajaxCallback",
        "wrapper" => "options-wrapper",
        "effect" => "fade",
      ],
      "#limit_validation_errors" => [], // Prevent validation errors on add option.
    ];

    return $form;
  }

  /**
   * Ajax callback for adding options.
   */
  public function addOption(array &$form, FormStateInterface $form_state) {
    $options_data = $form_state->get("options_data");
    $options_data[] = []; // Add a new empty option.
    $form_state->set("options_data", $options_data);
    $form_state->setRebuild(TRUE);
  }

  /**
   * Ajax callback to replace the options wrapper.
   */
  public function ajaxCallback(array &$form, FormStateInterface $form_state) {
    return $form["options_wrapper"];
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\voting_system\Entity\VotingQuestion $entity */
    $entity = $this->getEntity();

    // Set the custom values.
    $entity->set("title", $form_state->getValue("title"));
    $entity->set("show_results", $form_state->getValue("show_results"));

    $status = parent::save($form, $form_state);

    // Save options.
    $options_data = $form_state->getValue("options");
    $option_storage = $this->entityTypeManager->getStorage("voting_option");
    $file_storage = $this->entityTypeManager->getStorage("file");

    // First, delete options that were removed (if any).
    if (!$entity->isNew()) {
      $existing_options = $option_storage->loadByProperties(["question_id" => $entity->id()]);
      $existing_option_ids = array_keys($existing_options);
      $submitted_option_ids = [];
      foreach ($options_data as $option) {
        if (isset($option["id"])) {
          $submitted_option_ids[] = $option["id"];
        }
      }
      $options_to_delete = array_diff($existing_option_ids, $submitted_option_ids);
      if (!empty($options_to_delete)) {
        foreach ($option_storage->loadMultiple($options_to_delete) as $option_to_delete) {
          // Delete associated file if any.
          if ($option_to_delete->get("image")->target_id) {
            $file = $file_storage->load($option_to_delete->get("image")->target_id);
            if ($file) {
              $file->delete();
            }
          }
          $option_to_delete->delete();
        }
      }
    }

    foreach ($options_data as $option_values) {
      $file_id = !empty($option_values["image"]) && is_array($option_values["image"]) ? reset($option_values["image"]) : ($option_values["image"] ?? NULL);

      if (isset($option_values["id"]) && !empty($option_values["id"])) {
        // Update existing option.
        $option = $option_storage->load($option_values["id"]);
        $option->set("title", $option_values["title"]);
        $option->set("description", $option_values["description"]);
        $option->set("image", $file_id); // Set the new file ID.
        $option->save();

        // Set file status to permanent.
        if ($file_id) {
          $file = $file_storage->load($file_id);
          if ($file && !$file->isPermanent()) {
            $file->setPermanent();
            $file->save();
            $this->entityTypeManager->getStorage("file")->getUsageManager()->add($file, "voting_system", "voting_option", $option->id());
          }
        }
      }
      else {
        // Create new option.
        $option = $option_storage->create([
          "question_id" => $entity->id(),
          "title" => $option_values["title"],
          "description" => $option_values["description"],
          "image" => $file_id,
        ]);
        $option->save();

        // Set file status to permanent.
        if ($file_id) {
          $file = $file_storage->load($file_id);
          if ($file && !$file->isPermanent()) {
            $file->setPermanent();
            $file->save();
            $this->entityTypeManager->getStorage("file")->getUsageManager()->add($file, "voting_system", "voting_option", $option->id());
          }
        }
      }
    }

    $this->messenger()->addStatus($this->t("Voting Question %label has been saved.", ["%label" => $entity->label()]));

    $form_state->setRedirect("entity.voting_question.collection");
    return $status;
  }

}
