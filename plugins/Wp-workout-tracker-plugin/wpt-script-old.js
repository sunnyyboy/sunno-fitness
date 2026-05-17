jQuery(document).ready(function ($) {
  // =========================
  // Load Programs
  // =========================
  function loadPrograms() {
    $.post(wpt_ajax.ajax_url, { action: "wpt_get_programs" }, function (res) {
      if (res.success) {
        let html = "";
        res.data.forEach((p) => {
          html += `<div class="wpt-program-card" data-id="${p.id}" data-name="${p.name}" data-desc="${p.description}">
                        <h4>${p.name}</h4>
                        <small>${p.difficulty} • ${p.created_at}</small>
                        <p>${p.description || ""}</p>
                    </div>`;
        });
        $("#wpt-programs").html(html || "<p>No programs yet.</p>");
      }
    });
  }
  loadPrograms();

  // =========================
  // Navigation (Back Buttons)
  // =========================
  $("#wpt-back-main").on("click", function () {
    $("#wpt-create-view").hide();
    $("#wpt-main-view").show();
  });

  $("#wpt-back-step1").on("click", function () {
    $("#wpt-step2").hide();
    $("#wpt-step1").show();
  });

  $("#wpt-back-mg").on("click", function () {
    $("#wpt-exercise-form").hide();
    $("#wpt-muscle-group-cards").show();
    $(this).hide();
  });

  $("#pv-back-btn").on("click", function () {
    $("#pv-exercise-form").hide();
    $("#pv-muscle-group-cards").show();
    $(this).hide();
  });

  $("#wpt-back-btn").on("click", function () {
    $("#wpt-program-view").hide();
    $("#wpt-main-view").show();
  });

  $("#wpt-back-main-btn").on("click", function () {
    $("#wpt-muscle-groups-view").hide();
    $("#wpt-main-view").show();
  });

  // =========================
  // Create Program Flow
  // =========================
  $("#wpt-create-program-btn").on("click", function () {
    $("#wpt-main-view").hide();
    $("#wpt-create-view").show();
    $("#wpt-step1").show();
    $("#wpt-step2").hide();
  });

  $("#wpt-next-step").on("click", function () {
    let name = $("#wpt-name").val().trim();
    if (!name) {
      alert("Please enter program name");
      return;
    }
    $("#wpt-step1").hide();
    $("#wpt-step2").show();
  });

  $("#wpt-finish").on("click", function () {
    let name = $("#wpt-name").val().trim(),
      diff = $("#wpt-difficulty").val(),
      desc = $("#wpt-description").val();
    $.post(
      wpt_ajax.ajax_url,
      {
        action: "wpt_save_program",
        nonce: wpt_ajax.nonce,
        name: name,
        difficulty: diff,
        description: desc,
      },
      function (res) {
        if (res.success) {
          alert("Program saved!");
          $("#wpt-create-view").hide();
          $("#wpt-main-view").show();
          loadPrograms();
        }
      }
    );
  });

  // =========================
  // Program Details View - ONLY program cards are clickable here
  // =========================
  $(document).on("click", ".wpt-program-card", function () {
    let id = $(this).data("id"),
      name = $(this).data("name"),
      desc = $(this).data("desc");

    $("#wpt-main-view").hide();
    $("#wpt-program-view").show();
    $("#wpt-program-title").text(name);
    $("#wpt-program-desc").text(desc);
    $("#wpt-program-view").data("id", id);

    loadExercises(id);
  });

  // =========================
  // Load Exercises (FIXED - Only clickable when has_post is true)
  // =========================
  function loadExercises(programId) {
    $.post(
      wpt_ajax.ajax_url,
      { action: "wpt_get_exercises", program_id: programId },
      function (res) {
        if (res.success) {
          let html = "";
          res.data.forEach((ex) => {
            // Only make clickable if exercise has a post
            const hasPost = ex.has_post && ex.post_url && ex.post_url !== '';
            
            if (hasPost) {
              // Clickable exercise with post link
              html += `<div class="wpt-exercise-card wpt-clickable-exercise" data-post-url="${ex.post_url}">
                            <b>${ex.exercise_name}</b>
                            <p>${ex.sets} sets × ${ex.reps} reps</p>
                            <small>${ex.muscle_group}</small>
                            <div class="wpt-exercise-link">🔗 Click to view exercise details</div>
                          </div>`;
            } else {
              // Non-clickable exercise (no post)
              html += `<div class="wpt-exercise-card wpt-non-clickable-exercise">
                            <b>${ex.exercise_name}</b>
                            <p>${ex.sets} sets × ${ex.reps} reps</p>
                            <small>${ex.muscle_group}</small>
                          </div>`;
            }
          });
          $("#wpt-exercise-cards").html(html || "<p>No exercises yet.</p>");
        }
      }
    );
  }

  // =========================
  // Exercise Card Click Handler (Only for clickable exercises)
  // =========================
  $(document).on("click", ".wpt-clickable-exercise", function (e) {
    e.preventDefault();
    e.stopPropagation();
    const postUrl = $(this).data('post-url');
    if (postUrl) {
      window.open(postUrl, '_blank');
    }
  });

  // =========================
  // PREVENT CLICK on non-clickable exercises
  // =========================
  $(document).on("click", ".wpt-non-clickable-exercise", function (e) {
    e.preventDefault();
    e.stopPropagation();
    return false;
  });

  // =========================
  // Load Muscle Groups
  // =========================
  function loadMuscleGroups(container, isProgramView = false) {
    $.post(wpt_ajax.ajax_url, { action: "wpt_get_muscle_groups" }, function (
      res
    ) {
      if (res.success) {
        let html = "";
        for (const [group, exercises] of Object.entries(res.data)) {
          html += `<div class="${isProgramView ? "pv" : "wpt"}-mg-card" data-group="${group}">
                        <h4>${group}</h4>
                    </div>`;
        }
        $(container).html(html);
      }
    });
  }

  // =========================
  // Step 2 Add Exercise Flow
  // =========================
  $("#wpt-toggle-mg").on("click", function () {
    $("#wpt-muscle-group-cards").toggle();
    loadMuscleGroups("#wpt-muscle-group-cards", false);
  });

  $(document).on("click", ".wpt-mg-card", function () {
    let group = $(this).data("group");
    showExerciseForm("#wpt-exercise-form", group, false);
    $("#wpt-muscle-group-cards").hide();
    $("#wpt-back-mg").show();
  });

  // =========================
  // Program View Add Exercise
  // =========================
  $("#pv-toggle-mg").on("click", function () {
    $("#pv-muscle-group-cards").toggle();
    loadMuscleGroups("#pv-muscle-group-cards", true);
  });

  $(document).on("click", ".pv-mg-card", function () {
    let group = $(this).data("group");
    showExerciseForm("#pv-exercise-form", group, true);
    $("#pv-muscle-group-cards").hide();
    $("#pv-back-btn").show();
  });

  // =========================
  // Show Exercise Form
  // =========================
  function showExerciseForm(container, group, isProgramView) {
    $.post(wpt_ajax.ajax_url, { action: "wpt_get_muscle_groups" }, function (res) {
      if (res.success && res.data[group]) {
        let options = res.data[group]
          .map((e) => `<option value="${e}">${e}</option>`)
          .join("");
        let html = `<h4>${group} Exercises</h4>
                      <select id="ex-name">${options}</select>
                      <input type="number" id="ex-sets" placeholder="Sets">
                      <input type="number" id="ex-reps" placeholder="Reps">
                      <button id="save-ex" data-group="${group}" data-pv="${isProgramView ? 1 : 0}">Save Exercise</button>`;
        $(container).html(html).show();
      }
    });
  }

  $(document).on("click", "#save-ex", function () {
    let group = $(this).data("group"),
        isProgramView = $(this).data("pv") == 1,
        programId = isProgramView ? $("#wpt-program-view").data("id") : null,
        name = $("#ex-name").val(),
        sets = $("#ex-sets").val(),
        reps = $("#ex-reps").val();

    if (isProgramView) {
      $.post(
        wpt_ajax.ajax_url,
        {
          action: "wpt_save_exercise",
          nonce: wpt_ajax.nonce,
          program_id: programId,
          muscle_group: group,
          exercise_name: name,
          sets: sets,
          reps: reps,
        },
        function (res) {
          if (res.success) {
            alert("Exercise added!");
            $("#pv-exercise-form").hide();
            $("#pv-back-btn").hide();
            loadExercises(programId);
          } else {
            alert("Error saving exercise");
          }
        }
      );
    } else {
      // Append temp in create flow
      let html = `<div class="wpt-exercise-card wpt-non-clickable-exercise">
                      <b>${name}</b>
                      <p>${sets} sets × ${reps} reps</p>
                      <small>${group}</small>
                  </div>`;
      $("#wpt-exercise-list").append(html);
      $("#wpt-exercise-form").hide();
      $("#wpt-back-mg").hide();
    }
  });

  // =========================
  // View Muscle Groups Library
  // =========================
  $("#wpt-view-muscle-groups").on("click", function () {
    $("#wpt-main-view").hide();
    $("#wpt-muscle-groups-view").show();
    $.post(wpt_ajax.ajax_url, { action: "wpt_get_muscle_groups" }, function (
      res
    ) {
      if (res.success) {
        let html = "";
        for (const [group, exercises] of Object.entries(res.data)) {
          html += `<div class="wpt-program-card"><h4>${group}</h4><p>${exercises.join(
            ", "
          )}</p></div>`;
        }
        $("#wpt-muscle-groups").html(html);
      }
    });
  });
});