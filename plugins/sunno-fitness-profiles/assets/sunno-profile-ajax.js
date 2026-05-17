jQuery(document).ready(function($) {
    'use strict';

    // =================================================================
    // COACH PROFILE FORM SUBMISSION
    // =================================================================
    $('#coach-profile-update-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = form.find('.save-profile-btn');
        var messageElement = $('#coach-profile-message');
        
        // Validate form first
        if (!validateForm(form)) {
            messageElement.html('<p style="color: red;">Please fix the errors above before saving.</p>');
            scrollToFirstError(form);
            return false;
        }
        
        // Show loading state
        submitBtn.prop('disabled', true).addClass('loading').text('Saving...');
        messageElement.html('<p style="color: blue;">Saving profile...</p>');
        
        // Get form data
        var formData = new FormData(this);
        formData.append('action', 'save_coach_profile');
        
        $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    messageElement.html('<p style="color: green;">' + response.data.message + '</p>');
                } else {
                    messageElement.html('<p style="color: red;">' + response.data.message + '</p>');
                }
            },
            error: function() {
                messageElement.html('<p style="color: red;">Network error occurred. Please try again.</p>');
            },
            complete: function() {
                // Remove loading state
                submitBtn.prop('disabled', false).removeClass('loading').text('Save Profile');
                
                // Scroll to message
                $('html, body').animate({
                    scrollTop: messageElement.offset().top - 100
                }, 500);
            }
        });
    });

    // =================================================================
    // CLIENT PROFILE FORM SUBMISSION
    // =================================================================
    $('#client-profile-update-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = form.find('.save-profile-btn');
        var messageElement = $('#client-profile-message');
        
        // Validate form first
        if (!validateForm(form)) {
            messageElement.html('<p style="color: red;">Please fix the errors above before saving.</p>');
            scrollToFirstError(form);
            return false;
        }
        
        // Show loading state
        submitBtn.prop('disabled', true).addClass('loading').text('Saving...');
        messageElement.html('<p style="color: blue;">Saving profile...</p>');
        
        // Get form data
        var formData = new FormData(this);
        formData.append('action', 'save_client_profile');
        
        $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    messageElement.html('<p style="color: green;">' + response.data.message + '</p>');
                } else {
                    messageElement.html('<p style="color: red;">' + response.data.message + '</p>');
                }
            },
            error: function() {
                messageElement.html('<p style="color: red;">Network error occurred. Please try again.</p>');
            },
            complete: function() {
                // Remove loading state
                submitBtn.prop('disabled', false).removeClass('loading').text('Save Profile');
                
                // Scroll to message
                $('html, body').animate({
                    scrollTop: messageElement.offset().top - 100
                }, 500);
            }
        });
    });

    // =================================================================
    // PROFILE PICTURE HANDLING
    // =================================================================
    
    // Handle profile picture change for both coach and client
    $('input[type="file"][name*="profile_picture"]').on('change', function(e) {
        var userType = $(this).attr('name').includes('coach') ? 'coach' : 'client';
        var file = e.target.files[0];
        
        if (file) {
            // Validate file type
            if (!file.type.match('image.*')) {
                $('#' + userType + '-picture-message').html('<p style="color: red;">Please select a valid image file.</p>');
                return;
            }
            
            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                $('#' + userType + '-picture-message').html('<p style="color: red;">Image size must be less than 5MB.</p>');
                return;
            }
            
            var formData = new FormData();
            formData.append('action', 'save_profile_picture');
            formData.append('nonce', ajax_object.nonce);
            formData.append('profile_picture', file);
            
            var messageElement = $('#' + userType + '-picture-message');
            messageElement.html('<p style="color: blue;">Uploading picture...</p>');
            
            $.ajax({
                url: ajax_object.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        messageElement.html('<p style="color: green;">' + response.data.message + '</p>');
                        // Update the profile image
                        $('#' + userType + 'ProfileImg').attr('src', response.data.image_url).show();
                        $('#' + userType + 'ProfilePlaceholder').hide();
                        // Show remove button if it was hidden
                        $('#' + userType + 'ProfileImgContainer .remove-picture-btn').show();
                    } else {
                        messageElement.html('<p style="color: red;">' + response.data.message + '</p>');
                    }
                },
                error: function() {
                    messageElement.html('<p style="color: red;">Network error occurred. Please try again.</p>');
                }
            });
        }
    });
    
    // Handle profile picture removal for both coach and client
    $('.remove-picture-btn').on('click', function() {
        var userType = $(this).data('user-type');
        
        if (confirm('Are you sure you want to remove your profile picture?')) {
            var messageElement = $('#' + userType + '-picture-message');
            messageElement.html('<p style="color: blue;">Removing picture...</p>');
            
            $.post(ajax_object.ajax_url, {
                action: 'remove_profile_picture',
                nonce: ajax_object.nonce
            }, function(response) {
                if (response.success) {
                    messageElement.html('<p style="color: green;">' + response.data.message + '</p>');
                    // Hide the image and show placeholder
                    $('#' + userType + 'ProfileImg').hide();
                    $('#' + userType + 'ProfilePlaceholder').show();
                    // Hide the remove button
                    $('#' + userType + 'ProfileImgContainer .remove-picture-btn').hide();
                    // Clear file input
                    $('#' + userType + '_profile_picture').val('');
                } else {
                    messageElement.html('<p style="color: red;">' + response.data.message + '</p>');
                }
            }).fail(function() {
                messageElement.html('<p style="color: red;">Network error occurred. Please try again.</p>');
            });
        }
    });

    // Image preview when file is selected
    $('input[type="file"]').on('change', function(e) {
        var file = e.target.files[0];
        if (file && file.type.match('image.*')) {
            var reader = new FileReader();
            var userType = $(this).attr('id').includes('coach') ? 'coach' : 'client';
            
            reader.onload = function(e) {
                $('#' + userType + 'ProfileImg').attr('src', e.target.result).show();
                $('#' + userType + 'ProfilePlaceholder').hide();
                // Show remove button when new image is selected
                $('#' + userType + 'ProfileImgContainer .remove-picture-btn').show();
            }
            
            reader.readAsDataURL(file);
        }
    });

    // =================================================================
    // FORM VALIDATION FUNCTIONS
    // =================================================================
    
    // Real-time form validation
    $('.profile-form input, .profile-form select, .profile-form textarea').on('blur', function() {
        validateField($(this));
    });
    
    function validateField($field) {
        var value = $field.val();
        var isValid = true;
        var errorMessage = '';
        
        // Email validation
        if ($field.attr('type') === 'email' && value) {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            isValid = emailRegex.test(value);
            if (!isValid) {
                errorMessage = 'Please enter a valid email address';
            }
        }
        
        // Number validation
        if ($field.attr('type') === 'number' && value) {
            var numValue = parseFloat(value);
            if (isNaN(numValue) || numValue < 0) {
                errorMessage = 'Please enter a valid number';
                isValid = false;
            }
            
            // Specific validations for height and weight
            if ($field.attr('name') && $field.attr('name').includes('height') && value) {
                if (numValue < 100 || numValue > 250) {
                    errorMessage = 'Height should be between 100-250 cm';
                    isValid = false;
                }
            }
            
            if ($field.attr('name') && $field.attr('name').includes('weight') && value) {
                if (numValue < 30 || numValue > 300) {
                    errorMessage = 'Weight should be between 30-300 kg';
                    isValid = false;
                }
            }
        }
        
        // Required field validation
        if ($field.prop('required') && !value) {
            errorMessage = 'This field is required';
            isValid = false;
        }
        
        // Update field appearance
        if (!isValid) {
            showFieldError($field, errorMessage);
        } else {
            clearFieldError($field);
        }
        
        return isValid;
    }
    
    function showFieldError($field, message) {
        $field.addClass('error');
        // Remove existing error message
        $field.next('.field-error').remove();
        // Add error message
        $field.after('<span class="field-error">' + message + '</span>');
    }
    
    function clearFieldError($field) {
        $field.removeClass('error');
        $field.next('.field-error').remove();
    }
    
    function validateForm($form) {
        var isValid = true;
        
        // Clear previous errors
        $form.find('.field-error').remove();
        $form.find('.error').removeClass('error');
        
        // Validate all required fields
        $form.find('input[required], select[required]').each(function() {
            if (!validateField($(this))) {
                isValid = false;
            }
        });
        
        // Validate email fields
        $form.find('input[type="email"]').each(function() {
            if ($(this).val() && !validateField($(this))) {
                isValid = false;
            }
        });
        
        // Validate number fields
        $form.find('input[type="number"]').each(function() {
            if ($(this).val() && !validateField($(this))) {
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    function scrollToFirstError($form) {
        var $firstError = $form.find('.error').first();
        if ($firstError.length) {
            $('html, body').animate({
                scrollTop: $firstError.offset().top - 100
            }, 500);
        }
    }

    // =================================================================
    // ENHANCED USER EXPERIENCE
    // =================================================================
    
    // Auto-calculate age from birthday
    $('input[type="date"][name*="birthday"]').on('change', function() {
        var birthday = new Date($(this).val());
        var today = new Date();
        var age = today.getFullYear() - birthday.getFullYear();
        var m = today.getMonth() - birthday.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birthday.getDate())) {
            age--;
        }
        
        // Find the corresponding age select and set value
        var $ageSelect = $(this).closest('.form-row').find('select[name*="age"]');
        if ($ageSelect.length && age >= 18 && age <= 80) {
            $ageSelect.val(age);
        }
    });

    // Show/hide fitness goal suggestions
    $('select[name*="fitness_goal"]').on('change', function() {
        var goal = $(this).val();
        var $message = $(this).closest('.metabolic-field-group').find('.goal-suggestion');
        
        // Remove existing suggestion
        $message.remove();
        
        if (goal) {
            var suggestion = '';
            switch(goal) {
                case 'lose':
                    suggestion = 'Focus on calorie deficit and cardio exercises';
                    break;
                case 'gain':
                    suggestion = 'Focus on calorie surplus and strength training';
                    break;
                case 'maintain':
                    suggestion = 'Maintain current calorie intake and balanced exercise';
                    break;
            }
            
            if (suggestion) {
                $(this).after('<span class="goal-suggestion" style="display:block; color:#4CAF50; font-size:12px; margin-top:5px;">' + suggestion + '</span>');
            }
        }
    });

    // Activity level descriptions
    $('select[name*="activity_level"]').on('focus', function() {
        var $description = $(this).closest('.metabolic-field-group').find('.activity-description');
        if (!$description.length) {
            var descriptions = {
                'sedentary': 'Little to no exercise',
                'light': 'Light exercise 1-3 days/week',
                'moderate': 'Moderate exercise 3-5 days/week',
                'active': 'Hard exercise 6-7 days/week',
                'very': 'Very hard exercise, physical job'
            };
            
            var descriptionHtml = '<div class="activity-description" style="margin-top:5px;">';
            for (var key in descriptions) {
                descriptionHtml += '<div style="font-size:11px; color:#999;"><strong>' + key + ':</strong> ' + descriptions[key] + '</div>';
            }
            descriptionHtml += '</div>';
            
            $(this).after(descriptionHtml);
        }
    }).on('blur', function() {
        // Keep description visible for better UX
    });

    // =================================================================
    // FORM AUTO-SAVE INDICATOR (OPTIONAL)
    // =================================================================
    let saveTimeout;
    $('.profile-form input, .profile-form select, .profile-form textarea').on('input change', function() {
        var $form = $(this).closest('form');
        var $saveBtn = $form.find('.save-profile-btn');
        
        // Clear existing timeout
        if (saveTimeout) {
            clearTimeout(saveTimeout);
        }
        
        // Add unsaved changes indicator
        $saveBtn.addClass('unsaved').text('Save Changes*');
        
        // Auto-save after 5 seconds of inactivity (optional)
        // saveTimeout = setTimeout(function() {
        //     if (validateForm($form)) {
        //         $form.trigger('submit');
        //     }
        // }, 5000);
    });

    // Remove unsaved indicator after save
    $(document).ajaxSuccess(function(event, xhr, settings) {
        if (settings.data && settings.data.indexOf('action=save_') !== -1) {
            $('.save-profile-btn').removeClass('unsaved').text('Save Profile');
        }
    });
});