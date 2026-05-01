<?php

namespace Drupal\Tests\voting_system\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\voting_system\Entity\VotingQuestion;
use Drupal\voting_system\Entity\VotingOption;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Voting System core logic.
 *
 * @group voting_system
 */
#[RunTestsInSeparateProcesses]
class VotingSystemKernelTest extends KernelTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['system', 'user', 'file', 'image', 'voting_system'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('voting_question');
    $this->installEntitySchema('voting_option');
    $this->installEntitySchema('voting_vote');
    $this->installConfig(['voting_system']);
  }

  /**
   * Tests the voting manager and validator logic.
   */
  public function testVotingFlow() {
    /** @var \Drupal\voting_system\Service\VotingManager $manager */
    $manager = $this->container->get('voting_system.manager');
    /** @var \Drupal\voting_system\Service\VotingValidator $validator */
    $validator = $this->container->get('voting_system.validator');

    // Create a question.
    $question = VotingQuestion::create([
      'title' => 'Qual sua linguagem favorita?',
      'status' => 1,
      'show_results' => 1,
    ]);
    $question->save();

    // Create an option.
    $option = VotingOption::create([
      'title' => 'PHP',
      'question_id' => $question->id(),
    ]);
    $option->save();

    // Verify validator initially returns false.
    $this->assertFalse($validator->hasUserVoted($question->id(), 1));

    // Register a vote.
    $manager->registerVote($question->id(), $option->id(), 1, '127.0.0.1');

    // Verify validator now returns true.
    $this->assertTrue($validator->hasUserVoted($question->id(), 1));

    // Verify results repository.
    /** @var \Drupal\voting_system\Repository\VotingResultsRepository $repository */
    $repository = $this->container->get('voting_system.repository.results');
    $results = $repository->getResults($question->id());
    
    $this->assertCount(1, $results);
    $this->assertEquals($option->id(), $results[0]['option_id']);
    $this->assertEquals('PHP', $results[0]['title']);
    $this->assertEquals(1, $results[0]['total']);
  }

  /**
   * Tests aggregation of multiple votes.
   */
  public function testMultipleVotesAndResults() {
    /** @var \Drupal\voting_system\Service\VotingManager $manager */
    $manager = $this->container->get('voting_system.manager');
    /** @var \Drupal\voting_system\Repository\VotingResultsRepository $repository */
    $repository = $this->container->get('voting_system.repository.results');

    // Create a question.
    $question = VotingQuestion::create([
      'title' => 'Qual framework JS?',
      'status' => 1,
    ]);
    $question->save();

    // Create options.
    $option1 = VotingOption::create(['title' => 'React', 'question_id' => $question->id()]);
    $option1->save();
    $option2 = VotingOption::create(['title' => 'Vue', 'question_id' => $question->id()]);
    $option2->save();

    // Register votes (3 for option 1, 2 for option 2).
    $manager->registerVote($question->id(), $option1->id(), 2, '127.0.0.1');
    $manager->registerVote($question->id(), $option1->id(), 3, '127.0.0.1');
    $manager->registerVote($question->id(), $option1->id(), 4, '127.0.0.1');
    $manager->registerVote($question->id(), $option2->id(), 5, '127.0.0.1');
    $manager->registerVote($question->id(), $option2->id(), 6, '127.0.0.1');

    $results = $repository->getResults($question->id());
    
    // We expect 2 results, ordered by total descending.
    $this->assertCount(2, $results);

    // Option 1 has 3 votes.
    $this->assertEquals($option1->id(), $results[0]['option_id']);
    $this->assertEquals(3, $results[0]['total']);
    
    // Option 2 has 2 votes.
    $this->assertEquals($option2->id(), $results[1]['option_id']);
    $this->assertEquals(2, $results[1]['total']);
  }

  /**
   * Tests the unique vote constraint validation.
   */
  public function testVoteValidationConstraint() {
    // Create a test user and set it as the current user.
    $user = \Drupal\user\Entity\User::create([
      'name' => 'test_user',
      'status' => 1,
    ]);
    $user->save();
    $this->container->get('current_user')->setAccount($user);

    $question = VotingQuestion::create(['title' => 'Test unique vote constraint', 'status' => 1]);
    $question->save();
    
    $option = VotingOption::create(['title' => 'Option A', 'question_id' => $question->id()]);
    $option->save();

    // Register first vote for the current user.
    $manager = $this->container->get('voting_system.manager');
    $manager->registerVote($question->id(), $option->id(), $user->id(), '127.0.0.1');

    // Attempt to create a second vote for the same user and question.
    $duplicate_vote = \Drupal\voting_system\Entity\VotingVote::create([
      'question_id' => $question->id(),
      'option_id' => $option->id(),
      'user_id' => $user->id(),
      'ip_address' => '127.0.0.1',
    ]);
    
    // Validate the entity.
    $violations = $duplicate_vote->validate();
    
    // We expect 1 constraint violation.
    $this->assertCount(1, $violations);
    $this->assertEquals('You have already voted for this question.', $violations[0]->getMessage());
  }

}
