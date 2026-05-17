jQuery(document).ready(function($){
    let currentDate = $('#nt-current-date').val();
    let isMobile = window.innerWidth <= 767;

    // Make initialize function globally available for FED compatibility
    window.ntInitialize = function() {
        // Initial calculation
        calculateTotals();
    };

    // Check for mobile device
    function checkMobile() {
        isMobile = window.innerWidth <= 767;
        $('.desktop-only').toggle(!isMobile);
        $('.nt-mobile-view').toggle(isMobile);
        $('.nt-mobile-actions').toggle(isMobile);
    }

    // Initial check
    checkMobile();
    $(window).resize(checkMobile);

    // Add new meal row (desktop) or card (mobile)
    $('#nt-add-meal, #nt-add-meal-mobile').click(function(){
        if (isMobile) {
            addMobileMealCard();
        } else {
            addDesktopMealRow();
        }
        calculateTotals();
    });

    function addDesktopMealRow() {
        const newRow = $(`<tr>
            <td><input type="text" class="nt-meal" placeholder="Breakfast" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
            <td><input type="time" class="nt-time" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
            <td><input type="text" class="nt-food" placeholder="Food name" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
            <td><input type="number" class="nt-protein" value="0" step="0.1" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
            <td><input type="number" class="nt-fat" value="0" step="0.1" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
            <td><input type="number" class="nt-carbs" value="0" step="0.1" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
            <td><input type="number" class="nt-calories" value="0" step="0.1" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
            <td><input type="text" class="nt-notes" placeholder="Notes" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
            <td><button class="nt-remove button button-secondary">Remove</button></td>
        </tr>`);
        
        $('#nt-meals tbody').append(newRow);
    }

    function addMobileMealCard() {
        const index = $('.nt-meal-card').length;
        const newCard = $(`
        <div class="nt-meal-card">
            <div class="nt-meal-card-header">
                <div class="nt-meal-card-title">
                    <input type="text" class="nt-meal-mobile" placeholder="Meal" style="width: 80px; border: none; background: transparent; font-weight: bold; color: #fff;">
                    <input type="time" class="nt-time-mobile" style="border: none; background: transparent; color: #fff;">
                </div>
                <button class="nt-remove-mobile button button-small" data-index="${index}">×</button>
            </div>
            <div class="nt-meal-card-food">
                <input type="text" class="nt-food-mobile" placeholder="Food name" style="width: 100%; border: none; background: transparent; font-weight: bold; color: #fff;">
            </div>
            <div class="nt-meal-card-macros">
                <div class="nt-macro-item">
                    <span>Protein:</span>
                    <input type="number" class="nt-protein-mobile" value="0" step="0.1" style="width: 60px; padding: 2px; text-align: right; background: #1a1a1a; color: #fff; border: 1px solid #444;">
                    <span>g</span>
                </div>
                <div class="nt-macro-item">
                    <span>Fat:</span>
                    <input type="number" class="nt-fat-mobile" value="0" step="0.1" style="width: 60px; padding: 2px; text-align: right; background: #1a1a1a; color: #fff; border: 1px solid #444;">
                    <span>g</span>
                </div>
                <div class="nt-macro-item">
                    <span>Carbs:</span>
                    <input type="number" class="nt-carbs-mobile" value="0" step="0.1" style="width: 60px; padding: 2px; text-align: right; background: #1a1a1a; color: #fff; border: 1px solid #444;">
                    <span>g</span>
                </div>
                <div class="nt-macro-item">
                    <span>Calories:</span>
                    <input type="number" class="nt-calories-mobile" value="0" step="0.1" style="width: 60px; padding: 2px; text-align: right; background: #1a1a1a; color: #fff; border: 1px solid #444;">
                </div>
            </div>
            <div class="nt-meal-card-notes">
                <input type="text" class="nt-notes-mobile" placeholder="Notes" style="width: 100%; border: none; border-top: 1px solid #333; padding-top: 5px; margin-top: 5px; background: transparent; color: #b0b0b0;">
            </div>
        </div>`);
        
        $('.nt-meals-mobile').append(newCard);
    }

    // Remove meal
    $(document).on('click', '.nt-remove, .nt-remove-mobile', function(){
        if (isMobile) {
            $(this).closest('.nt-meal-card').remove();
            // Reindex remaining cards
            $('.nt-meal-card').each(function(index) {
                $(this).find('.nt-remove-mobile').attr('data-index', index);
            });
        } else {
            $(this).closest('tr').remove();
        }
        calculateTotals();
    });

    // Auto-calculate calories when macros change
    $(document).on('input', '.nt-protein, .nt-fat, .nt-carbs, .nt-protein-mobile, .nt-fat-mobile, .nt-carbs-mobile', function(){
        let protein, fat, carbs, caloriesField;
        
        if (isMobile && $(this).hasClass('nt-protein-mobile')) {
            const card = $(this).closest('.nt-meal-card');
            protein = parseFloat(card.find('.nt-protein-mobile').val()) || 0;
            fat = parseFloat(card.find('.nt-fat-mobile').val()) || 0;
            carbs = parseFloat(card.find('.nt-carbs-mobile').val()) || 0;
            caloriesField = card.find('.nt-calories-mobile');
        } else if (!isMobile) {
            const row = $(this).closest('tr');
            protein = parseFloat(row.find('.nt-protein').val()) || 0;
            fat = parseFloat(row.find('.nt-fat').val()) || 0;
            carbs = parseFloat(row.find('.nt-carbs').val()) || 0;
            caloriesField = row.find('.nt-calories');
        }
        
        if (caloriesField) {
            const calories = (protein * 4) + (fat * 9) + (carbs * 4);
            caloriesField.val(Math.round(calories));
            calculateTotals();
        }
    });

    // Calculate totals from both desktop and mobile views
    function calculateTotals() {
        const totals = { protein: 0, fat: 0, carbs: 0, calories: 0 };
        
        if (isMobile) {
            // Calculate from mobile cards
            $('.nt-meal-card').each(function() {
                totals.protein += parseFloat($(this).find('.nt-protein-mobile').val()) || 0;
                totals.fat += parseFloat($(this).find('.nt-fat-mobile').val()) || 0;
                totals.carbs += parseFloat($(this).find('.nt-carbs-mobile').val()) || 0;
                totals.calories += parseFloat($(this).find('.nt-calories-mobile').val()) || 0;
            });
        } else {
            // Calculate from desktop table
            $('#nt-meals tbody tr').each(function() {
                totals.protein += parseFloat($(this).find('.nt-protein').val()) || 0;
                totals.fat += parseFloat($(this).find('.nt-fat').val()) || 0;
                totals.carbs += parseFloat($(this).find('.nt-carbs').val()) || 0;
                totals.calories += parseFloat($(this).find('.nt-calories').val()) || 0;
            });
        }
        
        // Update totals display
        $('#nt-total-calories').text(Math.round(totals.calories));
        $('#nt-total-protein').text(totals.protein.toFixed(1));
        $('#nt-total-fat').text(totals.fat.toFixed(1));
        $('#nt-total-carbs').text(totals.carbs.toFixed(1));
        
        updateProgressBars(totals);
    }

    // Update progress bars
    function updateProgressBars(totals) {
        $('.nt-input-calories').each(function() {
            const key = $(this).data('key');
            const target = parseFloat($(this).val()) || 1;
            const consumed = totals[key] || 0;
            const percentage = Math.min(100, (consumed / target) * 100);
            
            $(`.nt-progress-fill[data-macro="${key}"]`).css('width', percentage + '%');
            
            // Update progress label
            const label = $(`.nt-progress-item:has([data-macro="${key}"]) .nt-progress-label`);
            const remaining = Math.max(0, target - consumed);
            label.find('span:last').text(`${consumed.toFixed(0)}/${target} (${remaining.toFixed(0)} left)`);
        });
    }

    // Date navigation
    $('#nt-load-date').click(loadDateData);
    $('#nt-prev-date').click(function() {
        const newDate = new Date(currentDate);
        newDate.setDate(newDate.getDate() - 1);
        $('#nt-current-date').val(newDate.toISOString().split('T')[0]);
        loadDateData();
    });
    $('#nt-next-date').click(function() {
        const newDate = new Date(currentDate);
        newDate.setDate(newDate.getDate() + 1);
        $('#nt-current-date').val(newDate.toISOString().split('T')[0]);
        loadDateData();
    });

    function loadDateData() {
        currentDate = $('#nt-current-date').val();
        
        $.post(nt_ajax.ajax_url, {
            action: 'nt_load_date',
            nonce: nt_ajax.nonce,
            date: currentDate
        }, function(response) {
            if (response.success) {
                // Clear current meals
                $('#nt-meals tbody').empty();
                $('.nt-meals-mobile').empty();
                
                // Update targets
                $.each(response.data.daily_target, function(key, value) {
                    $(`.nt-input-calories[data-key="${key}"]`).val(value);
                    $(`.nt-input-grams[data-key="${key}"]`).val(value);
                });
                
                // Add meals based on current view
                $.each(response.data.meals, function(index, meal) {
                    if (isMobile) {
                        $('.nt-meals-mobile').append(`<div class="nt-meal-card">
                            <div class="nt-meal-card-header">
                                <div class="nt-meal-card-title">${meal.meal} • ${meal.time}</div>
                                <button class="nt-remove-mobile button button-small" data-index="${index}">×</button>
                            </div>
                            <div class="nt-meal-card-food"><strong>${meal.food}</strong></div>
                            <div class="nt-meal-card-macros">
                                <div class="nt-macro-item"><span>Protein:</span><span class="nt-macro-value">${meal.protein}g</span></div>
                                <div class="nt-macro-item"><span>Fat:</span><span class="nt-macro-value">${meal.fat}g</span></div>
                                <div class="nt-macro-item"><span>Carbs:</span><span class="nt-macro-value">${meal.carbs}g</span></div>
                                <div class="nt-macro-item"><span>Calories:</span><span class="nt-macro-value">${meal.calories}</span></div>
                            </div>
                            ${meal.notes ? '<div class="nt-meal-card-notes">' + meal.notes + '</div>' : ''}
                        </div>`);
                    } else {
                        $('#nt-meals tbody').append(`<tr>
                            <td><input type="text" class="nt-meal" value="${meal.meal}" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
                            <td><input type="time" class="nt-time" value="${meal.time}" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
                            <td><input type="text" class="nt-food" value="${meal.food}" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
                            <td><input type="number" class="nt-protein" value="${meal.protein}" step="0.1" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
                            <td><input type="number" class="nt-fat" value="${meal.fat}" step="0.1" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
                            <td><input type="number" class="nt-carbs" value="${meal.carbs}" step="0.1" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
                            <td><input type="number" class="nt-calories" value="${meal.calories}" step="0.1" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
                            <td><input type="text" class="nt-notes" value="${meal.notes}" style="background: #1a1a1a; color: #fff; border: 1px solid #444;"></td>
                            <td><button class="nt-remove button button-secondary">Remove</button></td>
                        </tr>`);
                    }
                });
                
                calculateTotals();
            }
        });
    }

    // Calculate totals from macros button
    $('#nt-calculate').click(function(){
        if (isMobile) {
            $('.nt-protein-mobile').trigger('input');
        } else {
            $('.nt-protein').trigger('input');
        }
    });

    // Auto-update calorie targets when gram targets change
    $('.nt-input-grams').on('input', function(){
        const key = $(this).data('key');
        const grams = parseFloat($(this).val()) || 0;
        const caloriesPerGram = $(this).closest('tr').find('.nt-input-calories').data('calories-per-gram');
        const calories = grams * caloriesPerGram;
        
        $(this).closest('tr').find('.nt-input-calories').val(Math.round(calories));
        calculateTotals();
    });

    // Save data
    $('#nt-save').click(function(){
        const daily_target = {};
        $('.nt-input-calories').each(function(){ 
            daily_target[$(this).data('key')] = parseFloat($(this).val()) || 0; 
        });

        const meals = [];
        
        if (isMobile) {
            // Get data from mobile cards
            $('.nt-meal-card').each(function(index) {
                const card = $(this);
                meals.push({
                    meal: card.find('.nt-meal-mobile').val() || card.find('.nt-meal-card-title').text().split('•')[0].trim(),
                    time: card.find('.nt-time-mobile').val() || (card.find('.nt-meal-card-title').text().split('•')[1] ? card.find('.nt-meal-card-title').text().split('•')[1].trim() : ''),
                    food: card.find('.nt-food-mobile').val() || card.find('.nt-meal-card-food').text().trim(),
                    protein: parseFloat(card.find('.nt-protein-mobile').val()) || 0,
                    fat: parseFloat(card.find('.nt-fat-mobile').val()) || 0,
                    carbs: parseFloat(card.find('.nt-carbs-mobile').val()) || 0,
                    calories: parseFloat(card.find('.nt-calories-mobile').val()) || 0,
                    notes: card.find('.nt-notes-mobile').val() || card.find('.nt-meal-card-notes').text().trim()
                });
            });
        } else {
            // Get data from desktop table
            $('#nt-meals tbody tr').each(function(index, tr){
                meals.push({
                    meal: $(tr).find('.nt-meal').val(),
                    time: $(tr).find('.nt-time').val(),
                    food: $(tr).find('.nt-food').val(),
                    protein: parseFloat($(tr).find('.nt-protein').val()) || 0,
                    fat: parseFloat($(tr).find('.nt-fat').val()) || 0,
                    carbs: parseFloat($(tr).find('.nt-carbs').val()) || 0,
                    calories: parseFloat($(tr).find('.nt-calories').val()) || 0,
                    notes: $(tr).find('.nt-notes').val()
                });
            });
        }

        // Show loading state
        const $saveBtn = $(this);
        const originalText = $saveBtn.text();
        $saveBtn.text('Saving...').prop('disabled', true).addClass('nt-loading');

        $.post(nt_ajax.ajax_url, {
            action: 'nt_save',
            nonce: nt_ajax.nonce,
            date: currentDate,
            daily_target: daily_target,
            meals: meals
        }, function(response){
            $saveBtn.text(originalText).prop('disabled', false).removeClass('nt-loading');
            
            if(response.success) {
                $('.nt-container').prepend('<div class="nt-success">Data saved successfully!</div>');
                setTimeout(() => $('.nt-success').fadeOut(), 3000);
            } else {
                $('.nt-container').prepend('<div class="nt-error">Error saving data.</div>');
            }
        }).fail(function(){
            $saveBtn.text(originalText).prop('disabled', false).removeClass('nt-loading');
            $('.nt-container').prepend('<div class="nt-error">Server error occurred.</div>');
        });
    });

    // Initialize charts if on history page
    if (typeof ntHistoryData !== 'undefined' && typeof initializeCharts === 'function') {
        initializeCharts();
    }

    window.initializeCharts = function() {
        // Calories chart
        const caloriesCtx = document.getElementById('nt-calories-chart');
        if (caloriesCtx) {
            new Chart(caloriesCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: ntHistoryData.dates,
                    datasets: [{
                        label: 'Calories Consumed',
                        data: ntHistoryData.calories,
                        borderColor: '#ff4757',
                        backgroundColor: 'rgba(255, 71, 87, 0.1)',
                        tension: 0.3,
                        fill: true
                    }, {
                        label: 'Calorie Target',
                        data: ntHistoryData.calorieTargets,
                        borderColor: '#6c757d',
                        borderDash: [5, 5],
                        fill: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: { display: true, text: 'Daily Calorie Intake' }
                    }
                }
            });
        }

        // Macros chart
        const macrosCtx = document.getElementById('nt-macros-chart');
        if (macrosCtx) {
            new Chart(macrosCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ntHistoryData.dates,
                    datasets: [{
                        label: 'Protein',
                        data: ntHistoryData.protein,
                        backgroundColor: '#00a8ff'
                    }, {
                        label: 'Fat',
                        data: ntHistoryData.fat,
                        backgroundColor: '#ff9e00'
                    }, {
                        label: 'Carbs',
                        data: ntHistoryData.carbs,
                        backgroundColor: '#00d2d3'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: { display: true, text: 'Macro Nutrient Intake' }
                    },
                    scales: {
                        x: { stacked: false },
                        y: { stacked: false }
                    }
                }
            });
        }
    };

    // Initial calculation
    calculateTotals();
});