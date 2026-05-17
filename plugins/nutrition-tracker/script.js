// Nutrition Tracker Script - Version 2.8
jQuery(document).ready(function($) {
    'use strict';
    
    // Global variables
    let ntCurrentDate = $('#nt-current-date').val();
    let ntIsSaving = false;
    let addMealClicked = false; // Prevent multiple clicks
    let removeMealClicked = false; // Prevent multiple remove clicks
    
    // Initialize the tracker
    window.ntInitialize = function() {
        console.log('Initializing Nutrition Tracker...');
        
        // Initialize date functionality
        initDateNavigation();
        
        // Initialize meal functionality
        initMealFunctionality();
        
        // Update progress bars on load
        updateProgressBars();
        updateCaloriesDisplay();
        
        console.log('Nutrition Tracker initialized successfully');
    };
    
    // Date navigation functionality
    function initDateNavigation() {
        // Previous date button
        $('#nt-prev-date').on('click', function() {
            const currentDate = new Date(ntCurrentDate);
            currentDate.setDate(currentDate.getDate() - 1);
            const newDate = currentDate.toISOString().split('T')[0];
            loadDateData(newDate);
        });
        
        // Next date button
        $('#nt-next-date').on('click', function() {
            const currentDate = new Date(ntCurrentDate);
            currentDate.setDate(currentDate.getDate() + 1);
            const newDate = currentDate.toISOString().split('T')[0];
            loadDateData(newDate);
        });
        
        // Load date button
        $('#nt-load-date').on('click', function() {
            const selectedDate = $('#nt-current-date').val();
            if (selectedDate) {
                loadDateData(selectedDate);
            }
        });
        
        // Date input change
        $('#nt-current-date').on('change', function() {
            ntCurrentDate = $(this).val();
            updateDisplayDate();
        });
    }
    
    // Meal functionality
    function initMealFunctionality() {
        // Add meal - desktop (ONLY 1 row)
        $('#nt-add-meal-desktop').on('click', function(e) {
            e.preventDefault();
            if (!addMealClicked) {
                addMealClicked = true;
                addNewMealRow();
                setTimeout(() => { addMealClicked = false; }, 500);
            }
        });
        
        // Add meal - mobile (ONLY 1 row)
        $('#nt-add-meal-mobile').on('click', function(e) {
            e.preventDefault();
            if (!addMealClicked) {
                addMealClicked = true;
                addNewMealRow();
                // Scroll to the new meal in mobile view
                $('html, body').animate({
                    scrollTop: $('.nt-meals-mobile').last().offset().top
                }, 500);
                setTimeout(() => { addMealClicked = false; }, 500);
            }
        });
        
        // Remove meal - desktop (FIXED - only removes 1 row)
        $(document).on('click', '.nt-remove', function(e) {
            e.preventDefault();
            if (!removeMealClicked) {
                removeMealClicked = true;
                const $row = $(this).closest('tr');
                const index = $row.index();
                removeMeal(index);
                setTimeout(() => { removeMealClicked = false; }, 500);
            }
        });
        
        // Remove meal - mobile (FIXED - only removes 1 row)
        $(document).on('click', '.nt-remove-mobile', function(e) {
            e.preventDefault();
            if (!removeMealClicked) {
                removeMealClicked = true;
                const index = $(this).data('index');
                removeMeal(index);
                setTimeout(() => { removeMealClicked = false; }, 500);
            }
        });
        
        // Save meal - desktop
        $(document).on('click', '.nt-save-meal', function() {
            const $row = $(this).closest('tr');
            saveMealData($row);
        });
        
        // Auto-calculate calories when macros change
        $(document).on('input', '.nt-protein, .nt-carbs, .nt-fat', function() {
            const $row = $(this).closest('tr');
            calculateCaloriesForRow($row);
        });
    }
    
    // Add new meal row (ONLY 1 row - FIXED)
    function addNewMealRow() {
        const $templateRow = $('#nt-meal-template-row');
        const $newRow = $templateRow.clone();
        
        // Remove template attributes and show
        $newRow.removeAttr('id')
               .removeAttr('style')
               .addClass('nt-meal-row')
               .show();
        
        // Clear values except time (set to current time)
        const now = new Date();
        const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                          now.getMinutes().toString().padStart(2, '0');
        
        $newRow.find('.nt-meal').val('');
        $newRow.find('.nt-time').val(timeString);
        $newRow.find('.nt-food').val('');
        $newRow.find('.nt-protein').val('0');
        $newRow.find('.nt-carbs').val('0');
        $newRow.find('.nt-fat').val('0');
        $newRow.find('.nt-calories').val('0');
        $newRow.find('.nt-notes').val('');
        
        // Insert before template row
        $templateRow.before($newRow);
        
        console.log('New meal row added (single row)');
    }
    
    // Remove meal (FIXED - only removes 1 row)
    function removeMeal(index) {
        // Remove from desktop table
        const $rows = $('.nt-meal-row');
        if ($rows.length > index) {
            $rows.eq(index).remove();
        }
        
        // Update totals
        updateTotals();
        
        console.log('Meal removed at index:', index);
    }
    
    // Save individual meal data
    function saveMealData($row) {
        const mealData = getMealDataFromRow($row);
        
        // Validate meal data
        if (!mealData.meal.trim() && !mealData.food.trim()) {
            showTempMessage('Please enter at least a meal name or food item', 'error');
            return;
        }
        
        // Show saving indicator
        const $saveButton = $row.find('.nt-save-meal');
        const originalText = $saveButton.text();
        $saveButton.text('Saving...').prop('disabled', true);
        
        // Save all data
        saveData(function() {
            $saveButton.text('Saved!');
            setTimeout(() => {
                $saveButton.text(originalText).prop('disabled', false);
            }, 2000);
        });
    }
    
    // Get meal data from a single row
    function getMealDataFromRow($row) {
        return {
            meal: $row.find('.nt-meal').val(),
            time: $row.find('.nt-time').val(),
            food: $row.find('.nt-food').val(),
            protein: parseFloat($row.find('.nt-protein').val()) || 0,
            carbs: parseFloat($row.find('.nt-carbs').val()) || 0,
            fat: parseFloat($row.find('.nt-fat').val()) || 0,
            calories: parseFloat($row.find('.nt-calories').val()) || 0,
            notes: $row.find('.nt-notes').val()
        };
    }
    
    // Calculate calories for a specific row
    function calculateCaloriesForRow($row) {
        const protein = parseFloat($row.find('.nt-protein').val()) || 0;
        const carbs = parseFloat($row.find('.nt-carbs').val()) || 0;
        const fat = parseFloat($row.find('.nt-fat').val()) || 0;
        
        // Calculate calories (4 cal/g protein, 4 cal/g carbs, 9 cal/g fat)
        const calories = (protein * 4) + (carbs * 4) + (fat * 9);
        
        // Update calories field
        $row.find('.nt-calories').val(Math.round(calories));
        
        // Update totals
        updateTotals();
    }
    
    // Update progress bars (including calories)
    function updateProgressBars() {
        const totals = getTotalsData();
        const targets = getTargetsData();
        
        // Update macro progress bars
        ['protein', 'carbs', 'fat', 'calories'].forEach(macro => {
            const target = targets[macro] || 1;
            const consumed = totals[macro] || 0;
            const percentage = Math.min(100, (consumed / target) * 100);
            
            $(`.nt-progress-fill[data-macro="${macro}"]`).css('width', percentage + '%');
            
            if (macro !== 'calories') {
                $(`.nt-progress-item:has([data-macro="${macro}"]) .nt-progress-label span:last-child`)
                    .text(`${consumed.toFixed(1)}/${target}g (${Math.max(0, target - consumed).toFixed(1)}g left)`);
            } else {
                $(`.nt-progress-item:has([data-macro="${macro}"]) .nt-progress-label span:last-child`)
                    .text(`${consumed.toFixed(0)}/${target} (${Math.max(0, target - consumed).toFixed(0)} left)`);
            }
        });
        
        // Update calories progress in intake section
        const calorieTarget = targets.calories || 2000;
        const calorieConsumed = totals.calories || 0;
        const caloriePercentage = Math.min(100, (calorieConsumed / calorieTarget) * 100);
        
        $('.nt-calories-progress-fill').css('width', caloriePercentage + '%');
        $('.nt-calories-percentage').text(Math.round(caloriePercentage) + '%');
    }
    
    // Update calories display
    function updateCaloriesDisplay() {
        const totals = getTotalsData();
        const targets = getTargetsData();
        
        const consumed = totals.calories || 0;
        const target = targets.calories || 2000;
        const remaining = Math.max(0, target - consumed);
        
        $('.nt-calories-consumed .nt-calories-number').text(consumed);
        $('.nt-calories-target .nt-calories-number').text(target);
        $('.nt-calories-remaining .nt-calories-number').text(remaining);
    }
    
    // Update totals display
    function updateTotals() {
        const totals = getTotalsData();
        
        $('#nt-total-calories').text(totals.calories.toFixed(1));
        $('#nt-total-protein').text(totals.protein.toFixed(1));
        $('#nt-total-fat').text(totals.fat.toFixed(1));
        $('#nt-total-carbs').text(totals.carbs.toFixed(1));
        
        updateProgressBars();
        updateCaloriesDisplay();
    }
    
    // Get meals data from form
    function getMealsData() {
        const meals = [];
        
        $('.nt-meal-row').each(function() {
            const meal = getMealDataFromRow($(this));
            
            // Only add meal if it has at least a name or food item
            if (meal.meal.trim() || meal.food.trim()) {
                meals.push(meal);
            }
        });
        
        return meals;
    }
    
    // Get totals data
    function getTotalsData() {
        const meals = getMealsData();
        const totals = {
            protein: 0,
            carbs: 0,
            fat: 0,
            calories: 0
        };
        
        meals.forEach(meal => {
            totals.protein += meal.protein;
            totals.carbs += meal.carbs;
            totals.fat += meal.fat;
            totals.calories += meal.calories;
        });
        
        return totals;
    }
    
    // Get targets data
    function getTargetsData() {
        // This would typically come from hidden inputs or a separate form
        // For now, using defaults - in real implementation, this would be dynamic
        return {
            protein: 150,
            carbs: 200,
            fat: 50,
            calories: 2000
        };
    }
    
    // Save data via AJAX
    function saveData(callback = null) {
        if (ntIsSaving) return;
        
        ntIsSaving = true;
        const $saveStatus = $('.nt-save-status');
        
        // Show saving state
        $saveStatus.removeClass('success error').text('Saving data...').show();
        
        const meals = getMealsData();
        const totals = getTotalsData();
        const targets = getTargetsData();
        
        $.post(nt_ajax.ajax_url, {
            action: 'nt_save',
            nonce: nt_ajax.nonce,
            date: ntCurrentDate,
            meals: meals,
            daily_target: targets,
            totals: totals
        }, function(response) {
            ntIsSaving = false;
            
            if (response.success) {
                $saveStatus.removeClass('error').addClass('success').text('Data saved successfully!');
                
                // Hide success message after 3 seconds
                setTimeout(() => {
                    $saveStatus.fadeOut();
                }, 3000);
                
                console.log('Data saved successfully');
                
                if (callback) callback();
            } else {
                $saveStatus.removeClass('success').addClass('error').text('Error saving data!');
                console.error('Save error:', response);
            }
        }).fail(function(xhr, status, error) {
            ntIsSaving = false;
            $saveStatus.removeClass('success').addClass('error').text('Error saving data!');
            console.error('AJAX error:', error);
        });
    }
    
    // Load date data
    function loadDateData(date) {
        if (!date) return;
        
        // Show loading state
        $('.nt-container').addClass('nt-loading');
        
        $.post(nt_ajax.ajax_url, {
            action: 'nt_load_date',
            nonce: nt_ajax.nonce,
            date: date
        }, function(response) {
            $('.nt-container').removeClass('nt-loading');
            
            if (response.success) {
                ntCurrentDate = date;
                $('#nt-current-date').val(date);
                updateDisplayDate();
                
                // The page will reload with new data via PHP
                window.location.reload();
            } else {
                console.error('Load error:', response);
                showTempMessage('Error loading date data', 'error');
            }
        }).fail(function(xhr, status, error) {
            $('.nt-container').removeClass('nt-loading');
            console.error('AJAX error:', error);
            showTempMessage('Error loading date data', 'error');
        });
    }
    
    // Update display date
    function updateDisplayDate() {
        const date = new Date(ntCurrentDate);
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        const displayDate = date.toLocaleDateString(undefined, options);
        $('#nt-display-date').text(displayDate);
    }
    
    // Show temporary message
    function showTempMessage(message, type = 'info') {
        const $message = $('<div class="nt-message"></div>')
            .text(message)
            .addClass('nt-message-' + type)
            .css({
                position: 'fixed',
                top: '20px',
                right: '20px',
                padding: '15px 20px',
                borderRadius: '4px',
                color: 'white',
                zIndex: 10000,
                fontWeight: '500'
            });
        
        if (type === 'success') {
            $message.css('background', '#4CAF50');
        } else if (type === 'error') {
            $message.css('background', '#f44336');
        } else {
            $message.css('background', '#2196F3');
        }
        
        $('body').append($message);
        
        setTimeout(() => {
            $message.fadeOut(300, function() {
                $(this).remove();
            });
        }, 3000);
    }
    
    // Auto-initialize if on tracker page
    if ($('#nt-current-date').length) {
        window.ntInitialize();
    }
});