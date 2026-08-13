document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    var containers = document.querySelectorAll('.wp-quiz-container');

    containers.forEach(function(container) {
        var quizId = container.getAttribute('data-quiz-id');
        var steps = container.querySelectorAll('.wp-quiz-step');
        var prevBtn = container.querySelector('.wp-quiz-btn-prev');
        var nextBtn = container.querySelector('.wp-quiz-btn-next');
        var progressBar = container.querySelector('.wp-quiz-progress-bar');
        var leadForm = container.querySelector('.wp-quiz-lead-form');
        var errorBox = container.querySelector('.wp-quiz-error-message');
        var loader = container.querySelector('.wp-quiz-loader');
        var answersContainer = container.querySelector('.wp-quiz-answers-container');

        var currentStepIdx = 0;
        var totalSteps = steps.length; // Includes question steps + the form gate step
        var selectedAnswers = {}; // Mapping of question_id -> answer_id

        initQuiz();

        function initQuiz() {
            showStep(currentStepIdx);

            // Answer options click handler
            container.querySelectorAll('.wp-quiz-answer-option').forEach(function(option) {
                option.addEventListener('click', function() {
                    var qId = this.getAttribute('data-q-id');
                    var aId = this.getAttribute('data-a-id');

                    // Deselect previous options for this question
                    container.querySelectorAll('.wp-quiz-answer-option[data-q-id="' + qId + '"]').forEach(function(opt) {
                        opt.classList.remove('wp-quiz-selected');
                    });

                    // Select current option
                    this.classList.add('wp-quiz-selected');
                    selectedAnswers[qId] = aId;

                    // Automatically enable or trigger NEXT if desired (Optional: we can just auto-advance, but let's stick to standard buttons)
                    updateButtons();
                });
            });

            // Prev button click
            if (prevBtn) {
                prevBtn.addEventListener('click', function() {
                    if (currentStepIdx > 0) {
                        currentStepIdx--;
                        showStep(currentStepIdx);
                    }
                });
            }

            // Next button click
            if (nextBtn) {
                nextBtn.addEventListener('click', function() {
                    if (currentStepIdx < totalSteps - 1) {
                        // If current step is a question, ensure an answer is selected
                        var currentStep = steps[currentStepIdx];
                        if (currentStep.getAttribute('data-step-type') === 'question') {
                            var qId = currentStep.getAttribute('data-q-id');
                            if (!selectedAnswers[qId]) {
                                showError('Please select an answer to proceed.');
                                return;
                            }
                        }

                        hideError();
                        currentStepIdx++;
                        showStep(currentStepIdx);
                    }
                });
            }

            // Lead Form Submit
            if (leadForm) {
                leadForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    hideError();

                    var nameInput = container.querySelector('#wp_quiz_lead_name');
                    var emailInput = container.querySelector('#wp_quiz_lead_email');
                    var consentInput = container.querySelector('#wp_quiz_lead_consent');

                    var name = nameInput ? nameInput.value.trim() : '';
                    var email = emailInput ? emailInput.value.trim() : '';
                    var consent = consentInput ? consentInput.checked : false;

                    if (!name) {
                        showError('Name is required.');
                        return;
                    }

                    if (!email) {
                        showError('Email is required.');
                        return;
                    }

                    if (!consent) {
                        showError('You must agree to the privacy policy & consent terms to see results.');
                        return;
                    }

                    // Collect selected answers into an array
                    var answersArray = [];
                    for (var qId in selectedAnswers) {
                        if (selectedAnswers.hasOwnProperty(qId)) {
                            answersArray.push({
                                question_id: qId,
                                answer_id: selectedAnswers[qId]
                            });
                        }
                    }

                    // Trigger AJAX Submit
                    submitQuizLeads(name, email, consent, answersArray);
                });
            }
        }

        function showStep(index) {
            steps.forEach(function(step, idx) {
                if (idx === index) {
                    step.classList.add('wp-quiz-active');
                } else {
                    step.classList.remove('wp-quiz-active');
                }
            });

            currentStepIdx = index;
            updateProgressBar();
            updateButtons();
        }

        function updateProgressBar() {
            if (!progressBar) return;
            // The last step is the form gate; we want progress bar to represent question completion
            // Excluding the form gate, questions represent totalSteps - 1
            var questionStepsCount = totalSteps - 1;
            var pct = 0;
            if (questionStepsCount > 0) {
                pct = Math.round((currentStepIdx / questionStepsCount) * 100);
            }
            if (pct > 100) pct = 100;
            progressBar.style.width = pct + '%';
        }

        function updateButtons() {
            if (!prevBtn || !nextBtn) return;

            // Hide/show prev button
            if (currentStepIdx === 0) {
                prevBtn.classList.add('wp-quiz-hidden');
            } else {
                prevBtn.classList.remove('wp-quiz-hidden');
            }

            // Hide/show next button
            if (currentStepIdx === totalSteps - 1) {
                // We are on the lead form step (last step), next button is not needed
                nextBtn.classList.add('wp-quiz-hidden');
            } else {
                nextBtn.classList.remove('wp-quiz-hidden');
            }
        }

        function showError(msg) {
            if (errorBox) {
                errorBox.innerText = msg;
                errorBox.style.display = 'block';
            }
        }

        function hideError() {
            if (errorBox) {
                errorBox.style.display = 'none';
                errorBox.innerText = '';
            }
        }

        function submitQuizLeads(name, email, consent, answers) {
            // Show Loader and hide form step
            var currentStep = steps[currentStepIdx];
            currentStep.classList.remove('wp-quiz-active');
            if (prevBtn) prevBtn.classList.add('wp-quiz-hidden');
            if (nextBtn) nextBtn.classList.add('wp-quiz-hidden');
            if (progressBar) progressBar.parentElement.style.display = 'none';

            if (loader) {
                loader.classList.add('wp-quiz-active');
            }

            // Prepare REST API Payload
            var payload = {
                quiz_id: parseInt(quizId, 10),
                name: name,
                email: email,
                consent_given: consent,
                answers: answers
            };

            // Call WordPress REST API
            var endpoint = wpQuizParams.rest_url + 'wp-quiz/v1/submit';

            fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': wpQuizParams.nonce
                },
                body: JSON.stringify(payload)
            })
            .then(function(response) {
                return response.json().then(function(data) {
                    if (!response.ok) {
                        throw new Error(data.message || 'Submission failed. Please try again.');
                    }
                    return data;
                });
            })
            .then(function(data) {
                // Hide Loader
                if (loader) loader.classList.remove('wp-quiz-active');

                // Render result inside the container
                if (data.html) {
                    container.innerHTML = data.html;
                } else {
                    container.innerHTML = '<div class="wp-quiz-result"><div class="wp-quiz-result-title">Thank you!</div><div class="wp-quiz-result-description">Your submission has been received.</div></div>';
                }
            })
            .catch(function(err) {
                // Show form again and display error
                if (loader) loader.classList.remove('wp-quiz-active');
                currentStep.classList.add('wp-quiz-active');
                if (prevBtn) prevBtn.classList.remove('wp-quiz-hidden');
                if (progressBar) progressBar.parentElement.style.display = 'block';
                showError(err.message || 'An error occurred during submission.');
            });
        }
    });
});
