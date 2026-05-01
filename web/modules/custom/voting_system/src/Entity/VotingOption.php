<?php

namespace Drupal\voting_system\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines the Voting Option entity.
 */
#[ContentEntityType(
  id: "voting_option",
  label: new TranslatableMarkup("Voting Option"),
  base_table: "voting_option",
  admin_permission: "administer voting system",
  entity_keys: [
    "id" => "id",
    "uuid" => "uuid",
    "label" => "title",
  ]
)]
class VotingOption extends ContentEntityBase {

  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {

    $fields = parent::baseFieldDefinitions($entity_type);

    $fields["id"] = BaseFieldDefinition::create("integer")->setReadOnly(TRUE);
    $fields["uuid"] = BaseFieldDefinition::create("uuid")->setReadOnly(TRUE);

    $fields["question_id"] = BaseFieldDefinition::create("entity_reference")
      ->setLabel(t("Question"))
      ->setSetting("target_type", "voting_question")
      ->setRequired(TRUE);

    $fields["title"] = BaseFieldDefinition::create("string")
      ->setLabel(t("Title"))
      ->setRequired(TRUE);

    $fields["description"] = BaseFieldDefinition::create("string_long")
      ->setLabel(t("Description"));

    $fields["image"] = BaseFieldDefinition::create("image")
      ->setLabel(t("Image"))
      ->setSettings([
        "file_directory" => "voting_options",
        "alt_field_required" => FALSE,
        "file_extensions" => "png gif jpg jpeg",
      ])
      ->setDisplayOptions("form", [
        "label" => "hidden",
        "type" => "image_widget",
        "weight" => 5,
      ])
      ->setDisplayConfigurable("form", TRUE);

    return $fields;
  }

}
