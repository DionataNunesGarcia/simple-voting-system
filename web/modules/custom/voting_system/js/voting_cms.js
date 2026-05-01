(function ($, Drupal, drupalSettings) {
  'use strict';

  Drupal.behaviors.votingCms = {
    attach: function (context, settings) {
      // List page logic
      if ($('#voting-list-app', context).length) {
        this.loadQuestions();
      }

      // Question page logic
      if ($('#voting-question-app', context).length) {
        var questionId = settings.votingSystem.questionId;
        this.loadQuestion(questionId);
      }
    },

    loadQuestions: function () {
      $('#voting-list-app').html('<p>Loading questions...</p>');
      $.ajax({
        url: '/api/voting/questions',
        method: 'GET',
        success: function (response) {
          if (response.status === 'success') {
            var html = '<ul>';
            response.data.forEach(function (q) {
              html += '<li><a href="/vote/' + q.id + '">' + q.title + '</a></li>';
            });
            html += '</ul>';
            if (response.data.length === 0) {
              html = '<p>No active questions found.</p>';
            }
            $('#voting-list-app').html(html);
          } else {
            $('#voting-list-app').html('<p>Error loading questions.</p>');
          }
        },
        error: function () {
          $('#voting-list-app').html('<p>Failed to load questions.</p>');
        }
      });
    },

    loadQuestion: function (id) {
      var self = this;
      $('#voting-question-app').html('<p>Loading question...</p>');
      $.ajax({
        url: '/api/voting/questions/' + id,
        method: 'GET',
        success: function (response) {
          if (response.status === 'success') {
            self.renderQuestion(response.data);
          } else {
            $('#voting-question-app').html('<p>' + response.message + '</p>');
          }
        },
        error: function () {
          $('#voting-question-app').html('<p>Failed to load question.</p>');
        }
      });
    },

    renderQuestion: function (data) {
      var html = '<h2>' + data.title + '</h2>';
      html += '<form id="voting-form" data-question-id="' + data.id + '">';
      data.options.forEach(function (opt) {
        html += '<div class="voting-option">';
        html += '<label><input type="radio" name="option_id" value="' + opt.id + '" required> ' + opt.title + '</label>';
        if (opt.image_url) {
          html += '<div class="option-image" style="margin-top: 10px;"><img src="' + opt.image_url + '" alt="' + opt.title + '" style="max-width: 200px; height: auto;"></div>';
        }
        if (opt.description) {
          html += '<p class="description">' + opt.description + '</p>';
        }
        html += '</div>';
      });
      html += '<br><button type="submit" class="button button--primary">Vote</button>';
      html += '</form>';
      html += '<div id="voting-results-app" style="margin-top: 20px;"></div>';
      
      $('#voting-question-app').html(html);

      $('#voting-form').on('submit', function (e) {
        e.preventDefault();
        var optionId = $('input[name="option_id"]:checked').val();
        if (!optionId) return;

        var postData = {
          question_id: data.id,
          option_id: optionId
        };

        $.ajax({
          url: '/api/voting/vote',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify(postData),
          success: function (res) {
            if (res.status === 'success') {
              alert(res.message);
              $('#voting-form').hide();
              Drupal.behaviors.votingCms.loadResults(data.id);
            } else {
              alert('Error: ' + res.message);
            }
          },
          error: function (xhr) {
            var msg = 'Failed to vote.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
              msg = xhr.responseJSON.message;
            }
            alert('Error: ' + msg);
          }
        });
      });
      
      // Auto load results if possible
      this.loadResults(data.id);
    },

    loadResults: function (id) {
      $.ajax({
        url: '/api/voting/questions/' + id + '/results',
        method: 'GET',
        success: function (response) {
          if (response.status === 'success') {
            var html = '<h3>Results</h3><ul>';
            var totalVotes = 0;
            response.data.forEach(function (r) {
              totalVotes += parseInt(r.total, 10);
            });
            response.data.forEach(function (r) {
              var percent = totalVotes > 0 ? Math.round((r.total / totalVotes) * 100) : 0;
              html += '<li>' + r.title + ': ' + r.total + ' votes (' + percent + '%)</li>';
            });
            html += '</ul>';
            if (response.data.length === 0) {
              html = '<p>No results yet.</p>';
            }
            $('#voting-results-app').html(html);
          } else {
            console.log(response.message);
          }
        }
      });
    }

  };

})(jQuery, Drupal, drupalSettings);
