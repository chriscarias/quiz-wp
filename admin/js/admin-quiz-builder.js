jQuery(document).ready(function($) {
    'use strict';

    // Helper to generate unique IDs
    function generateId() {
        return 'id_' + Math.random().toString(36).substr(2, 9);
    }

    // Media Uploader handler
    $(document).on('click', '.wp-quiz-upload-media-btn', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var $input = $btn.siblings('.wp-quiz-media-url');
        var $preview = $btn.siblings('.wp-quiz-media-preview');

        var mediaUploader = wp.media({
            title: 'Select Image',
            button: { text: 'Use Image' },
            multiple: false
        });

        mediaUploader.on('select', function() {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $input.val(attachment.url).trigger('change');
            $preview.html('<img src="' + attachment.url + '" style="max-width:60px; max-height:60px;" />');
        });

        mediaUploader.open();
    });

    $(document).on('click', '.wp-quiz-remove-media-btn', function(e) {
        e.preventDefault();
        var $container = $(this).closest('.wp-quiz-media-container');
        $container.find('.wp-quiz-media-url').val('').trigger('change');
        $container.find('.wp-quiz-media-preview').empty();
    });

    // Add Question
    $('#wp-quiz-add-question-btn').on('click', function(e) {
        e.preventDefault();
        var qIndex = $('.wp-quiz-question-card').length;
        var qId = generateId();

        var html = `
        <div class="wp-quiz-card wp-quiz-question-card" data-q-index="${qIndex}">
            <div class="wp-quiz-card-header">
                <h4>Question #${qIndex + 1}</h4>
                <button type="button" class="wp-quiz-remove-btn wp-quiz-remove-question">Remove Question</button>
            </div>
            <div class="wp-quiz-field-group">
                <label>Question Text</label>
                <input type="text" name="wp_quiz_data[questions][${qIndex}][text]" value="" required placeholder="Enter question..." />
                <input type="hidden" name="wp_quiz_data[questions][${qIndex}][id]" value="${qId}" />
            </div>

            <div class="wp-quiz-answers-list">
                <label>Answers</label>
                <div class="wp-quiz-answers-container">
                    ${getAnswerTemplate(qIndex, 0)}
                    ${getAnswerTemplate(qIndex, 1)}
                </div>
                <button type="button" class="button wp-quiz-add-answer-btn" data-q-index="${qIndex}">+ Add Answer</button>
            </div>
        </div>`;

        $('#wp-quiz-questions-wrapper').append(html);
        updateQuestionIndexes();
    });

    // Remove Question
    $(document).on('click', '.wp-quiz-remove-question', function(e) {
        e.preventDefault();
        $(this).closest('.wp-quiz-question-card').remove();
        updateQuestionIndexes();
    });

    // Add Answer
    $(document).on('click', '.wp-quiz-add-answer-btn', function(e) {
        e.preventDefault();
        var $qCard = $(this).closest('.wp-quiz-question-card');
        var qIndex = $qCard.index();
        var aIndex = $qCard.find('.wp-quiz-answer-item').length;

        $qCard.find('.wp-quiz-answers-container').append(getAnswerTemplate(qIndex, aIndex));
        updateQuestionIndexes();
    });

    // Remove Answer
    $(document).on('click', '.wp-quiz-remove-answer', function(e) {
        e.preventDefault();
        var $answersContainer = $(this).closest('.wp-quiz-answers-container');
        if ($answersContainer.find('.wp-quiz-answer-item').length <= 2) {
            alert('A question must have at least 2 answers.');
            return;
        }
        $(this).closest('.wp-quiz-answer-item').remove();
        updateQuestionIndexes();
    });

    // Add Result Bracket
    $('#wp-quiz-add-result-btn').on('click', function(e) {
        e.preventDefault();
        var rIndex = $('.wp-quiz-result-card').length;
        var rId = generateId();

        var html = `
        <div class="wp-quiz-card wp-quiz-result-card" data-r-index="${rIndex}">
            <div class="wp-quiz-card-header">
                <h4>Result Bracket #${rIndex + 1}</h4>
                <button type="button" class="wp-quiz-remove-btn wp-quiz-remove-result">Remove Result</button>
            </div>
            <input type="hidden" name="wp_quiz_data[results][${rIndex}][id]" value="${rId}" />
            
            <div class="wp-quiz-field-group">
                <label>Result Title</label>
                <input type="text" name="wp_quiz_data[results][${rIndex}][title]" value="" required placeholder="e.g. Expert Marketer" />
            </div>
            
            <div class="wp-quiz-field-group">
                <label>Description</label>
                <textarea name="wp_quiz_data[results][${rIndex}][description]" rows="3" placeholder="Result summary/description..."></textarea>
            </div>

            <div class="wp-quiz-flex-row">
                <div class="wp-quiz-field-group">
                    <label>Min Score</label>
                    <input type="number" name="wp_quiz_data[results][${rIndex}][min_score]" value="0" step="1" required />
                </div>
                <div class="wp-quiz-field-group">
                    <label>Max Score</label>
                    <input type="number" name="wp_quiz_data[results][${rIndex}][max_score]" value="10" step="1" required />
                </div>
            </div>

            <div class="wp-quiz-field-group wp-quiz-media-container">
                <label>Optional Image</label>
                <input type="hidden" name="wp_quiz_data[results][${rIndex}][image]" class="wp-quiz-media-url" value="" />
                <div class="wp-quiz-image-preview wp-quiz-media-preview"></div>
                <button type="button" class="button wp-quiz-upload-media-btn">Select Image</button>
                <button type="button" class="button wp-quiz-remove-media-btn">Remove Image</button>
            </div>
        </div>`;

        $('#wp-quiz-results-wrapper').append(html);
        updateResultIndexes();
    });

    // Remove Result
    $(document).on('click', '.wp-quiz-remove-result', function(e) {
        e.preventDefault();
        $(this).closest('.wp-quiz-result-card').remove();
        updateResultIndexes();
    });

    function getAnswerTemplate(qIndex, aIndex) {
        var aId = generateId();
        return `
        <div class="wp-quiz-answer-item" data-a-index="${aIndex}">
            <input type="hidden" name="wp_quiz_data[questions][${qIndex}][answers][${aIndex}][id]" value="${aId}" />
            <div class="wp-quiz-answer-grid">
                <div>
                    <label style="font-size:11px;">Answer Text</label>
                    <input type="text" name="wp_quiz_data[questions][${qIndex}][answers][${aIndex}][text]" value="" required placeholder="Option text..." />
                </div>
                <div>
                    <label style="font-size:11px;">Weight (Points)</label>
                    <input type="number" name="wp_quiz_data[questions][${qIndex}][answers][${aIndex}][weight]" value="1" step="1" required />
                </div>
                <div class="wp-quiz-media-container">
                    <label style="font-size:11px;">Image (Optional)</label>
                    <input type="hidden" name="wp_quiz_data[questions][${qIndex}][answers][${aIndex}][image]" class="wp-quiz-media-url" value="" />
                    <div class="wp-quiz-media-preview" style="display:inline-block;"></div>
                    <button type="button" class="button button-small wp-quiz-upload-media-btn">Img</button>
                    <button type="button" class="button button-small wp-quiz-remove-media-btn">X</button>
                </div>
                <div>
                    <button type="button" class="wp-quiz-remove-btn wp-quiz-remove-answer" style="margin-top:18px;">Remove</button>
                </div>
            </div>
        </div>`;
    }

    function updateQuestionIndexes() {
        $('.wp-quiz-question-card').each(function(qIdx) {
            $(this).attr('data-q-index', qIdx);
            $(this).find('.wp-quiz-card-header h4').text('Question #' + (qIdx + 1));
            
            $(this).find('input, select, textarea').each(function() {
                var name = $(this).attr('name');
                if (name) {
                    name = name.replace(/wp_quiz_data\[questions\]\[\d+\]/, 'wp_quiz_data[questions][' + qIdx + ']');
                    $(this).attr('name', name);
                }
            });

            $(this).find('.wp-quiz-answer-item').each(function(aIdx) {
                $(this).find('input, select, textarea').each(function() {
                    var name = $(this).attr('name');
                    if (name) {
                        name = name.replace(/\[answers\]\[\d+\]/, '[answers][' + aIdx + ']');
                        $(this).attr('name', name);
                    }
                });
            });
        });
    }

    function updateResultIndexes() {
        $('.wp-quiz-result-card').each(function(rIdx) {
            $(this).attr('data-r-index', rIdx);
            $(this).find('.wp-quiz-card-header h4').text('Result Bracket #' + (rIdx + 1));

            $(this).find('input, select, textarea').each(function() {
                var name = $(this).attr('name');
                if (name) {
                    name = name.replace(/wp_quiz_data\[results\]\[\d+\]/, 'wp_quiz_data[results][' + rIdx + ']');
                    $(this).attr('name', name);
                }
            });
        });
    }
});
