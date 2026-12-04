(function () {
  function $(sel, root) {
    return (root || document).querySelector(sel);
  }
  function $all(sel, root) {
    return Array.prototype.slice.call((root || document).querySelectorAll(sel));
  }

  function initLocation() {
    var typeEl = $("#softanis_cc_location_type");
    if (!typeEl) return;

    var valueHidden = $("#softanis_cc_location_value");
    var pageSel = $("#softanis_cc_location_page");
    var postSel = $("#softanis_cc_location_post");
    var catSel = $("#softanis_cc_location_category");

    function syncValueHidden() {
      var type = typeEl.value;
      var val = "";
      if (type === "specific_page" && pageSel) val = pageSel.value || "";
      if (type === "specific_post" && postSel) val = postSel.value || "";
      if (type === "specific_category" && catSel) val = catSel.value || "";
      if (valueHidden) valueHidden.value = val;
    }

    function updateVisibility() {
      var type = typeEl.value;
      $all(".softanis-cc-location-value").forEach(function (wrap) {
        wrap.style.display = wrap.getAttribute("data-type") === type ? "inline-block" : "none";
      });
      syncValueHidden();
    }

    typeEl.addEventListener("change", updateVisibility);
    if (pageSel) pageSel.addEventListener("change", syncValueHidden);
    if (postSel) postSel.addEventListener("change", syncValueHidden);
    if (catSel) catSel.addEventListener("change", syncValueHidden);

    updateVisibility();
  }

  function safeJsonParse(str, fallback) {
    try {
      return JSON.parse(str);
    } catch (e) {
      return fallback;
    }
  }

  function initConditionsBuilder() {
    var mount = $("#softanis-cc-conditions-builder");
    var hidden = $("#softanis_cc_conditions");
    if (!mount || !hidden) return;

    var raw = mount.getAttribute("data-value") || "";
    var initial = [];
    if (raw && raw.trim().charAt(0) === "{") {
      // legacy object, ignore
      initial = [];
    } else if (raw && raw.trim().charAt(0) === "[") {
      initial = safeJsonParse(raw, []);
    }
    // Conditions are optional; default is empty.
    if (!Array.isArray(initial)) {
      initial = [];
    }

    // Always show at least one empty row in UI, but do not persist it unless user selects a field.
    if (initial.length === 0) {
      initial = [{ and: [{ field: "", op: "is", value: "" }] }];
    }

    function optionsForField(field) {
      if (field === "user_logged_in_status") {
        return {
          ops: [{ v: "is", t: "is" }],
          values: [
            { v: "logged_in", t: "logged in" },
            { v: "logged_out", t: "logged out" },
          ],
          valueType: "select",
        };
      }
      if (field === "user_role") {
        return {
          ops: [
            { v: "is_one_of", t: "is one of" },
            { v: "is_none_of", t: "is none of" },
          ],
          values: Object.keys((window.SoftanisCustomCodeAdmin && SoftanisCustomCodeAdmin.roles) || {}).map(function (k) {
            return { v: k, t: SoftanisCustomCodeAdmin.roles[k] };
          }),
          valueType: "multiselect",
        };
      }
      if (field === "user_registration_date") {
        return {
          ops: [
            { v: "on", t: "is on" },
            { v: "before", t: "is before" },
            { v: "after", t: "is after" },
          ],
          values: [],
          valueType: "date",
        };
      }
      if (field === "post_date") {
        return {
          ops: [
            { v: "on", t: "is on" },
            { v: "before", t: "is before" },
            { v: "after", t: "is after" },
          ],
          values: [],
          valueType: "date",
        };
      }
      return { ops: [{ v: "is", t: "is" }], values: [], valueType: "text" };
    }

    function render() {
      mount.innerHTML = "";

      initial.forEach(function (group, groupIndex) {
        var groupEl = document.createElement("div");
        groupEl.className = "softanis-cc-conditions-group";

        (group.and || []).forEach(function (row, rowIndex) {
          var rowEl = document.createElement("div");
          rowEl.className = "softanis-cc-condition-row";

          var fieldSel = document.createElement("select");
          [
            { v: "", t: "Choose condition…" },
            { v: "user_logged_in_status", t: "User Logged In Status" },
            { v: "user_role", t: "User Role" },
            { v: "user_registration_date", t: "User Registration Date" },
            { v: "post_date", t: "Post Date" },
          ].forEach(function (o) {
            var opt = document.createElement("option");
            opt.value = o.v;
            opt.textContent = o.t;
            if (o.v === (row.field || "")) opt.selected = true;
            fieldSel.appendChild(opt);
          });

          var opSel = document.createElement("select");
          var valueWrap = document.createElement("span");

          function renderOpAndValue() {
            var meta = optionsForField(fieldSel.value);
            opSel.innerHTML = "";
            meta.ops.forEach(function (o) {
              var opt = document.createElement("option");
              opt.value = o.v;
              opt.textContent = o.t;
              opSel.appendChild(opt);
            });
            opSel.value = row.op && meta.ops.some(function (o) { return o.v === row.op; }) ? row.op : meta.ops[0].v;

            valueWrap.innerHTML = "";
            if (meta.valueType === "select") {
              var vSel = document.createElement("select");
              meta.values.forEach(function (o) {
                var opt = document.createElement("option");
                opt.value = o.v;
                opt.textContent = o.t;
                vSel.appendChild(opt);
              });
              vSel.value = row.value || (meta.values[0] ? meta.values[0].v : "");
              vSel.addEventListener("change", syncFromUi);
              valueWrap.appendChild(vSel);
            } else if (meta.valueType === "multiselect") {
              var mSel = document.createElement("select");
              mSel.multiple = true;
              mSel.size = Math.min(6, Math.max(3, meta.values.length || 3));
              meta.values.forEach(function (o) {
                var opt = document.createElement("option");
                opt.value = o.v;
                opt.textContent = o.t;
                mSel.appendChild(opt);
              });
              var arr = Array.isArray(row.value) ? row.value : [];
              $all("option", mSel).forEach(function (opt) {
                if (arr.indexOf(opt.value) >= 0) opt.selected = true;
              });
              mSel.addEventListener("change", syncFromUi);
              valueWrap.appendChild(mSel);
            } else if (meta.valueType === "date") {
              var dateInp = document.createElement("input");
              dateInp.type = "date";
              dateInp.value = row.value || "";
              dateInp.addEventListener("input", syncFromUi);
              valueWrap.appendChild(dateInp);
            } else {
              var inp = document.createElement("input");
              inp.type = "text";
              inp.className = "regular-text";
              inp.value = row.value || "";
              inp.addEventListener("input", syncFromUi);
              valueWrap.appendChild(inp);
            }
          }

          function syncFromUi() {
            row.field = fieldSel.value;
            row.op = opSel.value;
            var meta = optionsForField(row.field);
            var valueEl = valueWrap.querySelector("select, input");
            if (!valueEl) {
              row.value = "";
            } else if (meta.valueType === "multiselect") {
              row.value = $all("option:checked", valueEl).map(function (o) { return o.value; });
            } else {
              row.value = valueEl.value;
            }
            writeHidden();
          }

          fieldSel.addEventListener("change", function () {
            row.field = fieldSel.value;
            renderOpAndValue();
            syncFromUi();
          });
          opSel.addEventListener("change", syncFromUi);

          renderOpAndValue();

          var andBtn = document.createElement("button");
          andBtn.type = "button";
          andBtn.className = "button";
          andBtn.textContent = "AND";
          andBtn.addEventListener("click", function () {
            group.and = group.and || [];
            group.and.splice(rowIndex + 1, 0, { field: "", op: "is", value: "" });
            render();
            writeHidden();
          });

          var delBtn = document.createElement("button");
          delBtn.type = "button";
          delBtn.className = "button-link-delete";
          delBtn.textContent = "Delete";
          delBtn.addEventListener("click", function () {
            group.and.splice(rowIndex, 1);
            if (group.and.length === 0) {
              initial.splice(groupIndex, 1);
            }
            if (initial.length === 0) {
              initial.push({ and: [{ field: "", op: "is", value: "" }] });
            }
            render();
            writeHidden();
          });

          rowEl.appendChild(fieldSel);
          rowEl.appendChild(opSel);
          rowEl.appendChild(valueWrap);
          rowEl.appendChild(andBtn);
          rowEl.appendChild(delBtn);
          groupEl.appendChild(rowEl);
        });

        var actions = document.createElement("div");
        actions.className = "softanis-cc-condition-actions";

        var orBtn = document.createElement("button");
        orBtn.type = "button";
        orBtn.className = "button";
        orBtn.textContent = "Add OR group";
        orBtn.addEventListener("click", function () {
          initial.splice(groupIndex + 1, 0, { and: [{ field: "", op: "is", value: "" }] });
          render();
          writeHidden();
        });

        actions.appendChild(orBtn);
        groupEl.appendChild(actions);

        mount.appendChild(groupEl);
        if (groupIndex < initial.length - 1) {
          var orSep = document.createElement("div");
          orSep.className = "softanis-cc-conditions-or";
          orSep.textContent = "OR";
          mount.appendChild(orSep);
        }
      });
    }

    function writeHidden() {
      // Persist only valid conditions (rows with field selected).
      var cleaned = [];
      initial.forEach(function (g) {
        if (!g || !Array.isArray(g.and)) return;
        var andRows = g.and
          .filter(function (r) {
            return r && typeof r.field === "string" && r.field.trim() !== "";
          })
          .map(function (r) {
            return { field: r.field, op: r.op, value: r.value };
          });
        if (andRows.length) cleaned.push({ and: andRows });
      });

      // Empty string means "no conditions".
      hidden.value = cleaned.length ? JSON.stringify(cleaned) : "";
    }

    render();
    writeHidden();

    // Ensure cleaned value is written right before submit.
    var form = mount.closest ? mount.closest("form") : null;
    if (form) {
      form.addEventListener("submit", function () {
        writeHidden();
      });
    }
  }

  function initCodeEditors() {
    if (!window.wp || !wp.codeEditor) return;

    var cfg = (window.SoftanisCustomCodeAdmin && SoftanisCustomCodeAdmin.codeEditor) || {};
    var ack = document.querySelector('input[name="php_ack"]');
    var initialPhpValue = null;

    function init(id, settings) {
      var el = document.getElementById(id);
      if (!el || !settings) return null;
      try {
        return wp.codeEditor.initialize(el, settings);
      } catch (e) {
        return null;
      }
    }

    var phpEditor = init("softanis_cc_php_code", cfg.php);
    var cssEditor = init("softanis_cc_css_code", cfg.css);
    var jsEditor = init("softanis_cc_js_code", cfg.js);

    function getPhpValue() {
      var el = document.getElementById("softanis_cc_php_code");
      if (!el) return "";
      return (el.value || "").trim();
    }

    function updateAckRequired() {
      if (!ack) return;
      var current = getPhpValue();
      var hasPhp = current.length > 0;
      var modified = initialPhpValue !== null && current !== initialPhpValue;

      // Required only when PHP field was modified and has content.
      ack.required = modified && hasPhp;

      if (!ack.required) {
        ack.checked = false;
      }
    }

    // Bind to textarea input.
    var phpTextarea = document.getElementById("softanis_cc_php_code");
    if (phpTextarea) {
      phpTextarea.addEventListener("input", updateAckRequired);
      phpTextarea.addEventListener("change", updateAckRequired);
    }
    // Bind to CodeMirror changes if available.
    if (phpEditor && phpEditor.codemirror) {
      phpEditor.codemirror.on("change", function () {
        // CodeMirror syncs to textarea on form submit; we also sync now for validation.
        phpEditor.codemirror.save();
        updateAckRequired();
      });
    }
    // Set initial value AFTER CodeMirror is initialized/synced.
    if (phpEditor && phpEditor.codemirror) {
      phpEditor.codemirror.save();
    }
    initialPhpValue = getPhpValue();
    updateAckRequired();

    // Prevent submit if required checkbox not checked.
    var form = phpTextarea ? phpTextarea.closest("form") : null;
    if (form && ack) {
      form.addEventListener("submit", function (e) {
        updateAckRequired();
        if (ack.required && !ack.checked) {
          e.preventDefault();
          ack.focus();
        }
      });
    }

    // Ensure they render correctly if inside hidden/changed UI.
    window.setTimeout(function () {
      [phpEditor, cssEditor, jsEditor].forEach(function (ed) {
        if (ed && ed.codemirror) {
          ed.codemirror.refresh();
        }
      });
    }, 150);
  }

  function initDeleteConfirm() {
    var links = $all('a.submitdelete');
    if (!links.length) return;

    var modal = null;
    var overlay = null;
    var confirmBtn = null;
    var cancelBtn = null;
    var messageEl = null;
    var pendingHref = null;

    function build() {
      overlay = document.createElement('div');
      overlay.className = 'softanis-cc-modal-overlay';
      overlay.style.display = 'none';

      modal = document.createElement('div');
      modal.className = 'softanis-cc-modal';
      modal.setAttribute('role', 'dialog');
      modal.setAttribute('aria-modal', 'true');
      modal.setAttribute('aria-labelledby', 'softanis-cc-modal-title');

      modal.innerHTML =
        '<div class="softanis-cc-modal-inner">' +
        '  <h2 id="softanis-cc-modal-title">Delete record?</h2>' +
        '  <p class="softanis-cc-modal-message"></p>' +
        '  <div class="softanis-cc-modal-actions">' +
        '    <button type="button" class="button button-secondary softanis-cc-modal-cancel">Cancel</button>' +
        '    <button type="button" class="button button-primary softanis-cc-modal-confirm">Delete</button>' +
        '  </div>' +
        '</div>';

      messageEl = $('.softanis-cc-modal-message', modal);
      cancelBtn = $('.softanis-cc-modal-cancel', modal);
      confirmBtn = $('.softanis-cc-modal-confirm', modal);

      function close() {
        overlay.style.display = 'none';
        pendingHref = null;
      }

      overlay.addEventListener('click', close);
      cancelBtn.addEventListener('click', close);
      document.addEventListener('keydown', function (e) {
        if (overlay.style.display === 'none') return;
        if (e.key === 'Escape') close();
      });
      confirmBtn.addEventListener('click', function () {
        if (pendingHref) window.location.href = pendingHref;
      });

      overlay.appendChild(modal);
      document.body.appendChild(overlay);
    }

    function open(href, label) {
      if (!overlay) build();
      pendingHref = href;
      messageEl.textContent = label || 'This action cannot be undone.';
      overlay.style.display = 'flex';
      confirmBtn && confirmBtn.focus();
    }

    // Delegate to handle pagination refreshes too.
    document.addEventListener('click', function (e) {
      var a = e.target && e.target.closest ? e.target.closest('a.submitdelete') : null;
      if (!a) return;
      e.preventDefault();
      open(a.href, a.getAttribute('aria-label') || '');
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initLocation();
    initConditionsBuilder();
    initCodeEditors();
    initDeleteConfirm();
  });
})();

