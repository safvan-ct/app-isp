function showLoader() {
    document.getElementById("backdrop-loader").style.display = "flex";
}

function hideLoader() {
    document.getElementById("backdrop-loader").style.display = "none";
}

toastr.options = {
    // closeButton: true,
    progressBar: true,
    positionClass: "toast-top-right", // Top-right, bottom-left, etc.
    timeOut: 5000, // 5 seconds
};

// On phones mobile.css shows each row of a table as a block: give the cells the name of their column
function labelCells(table) {
    const names = [...table.querySelectorAll("thead tr:last-child th")].map((th) =>
        th.querySelector(".visually-hidden") ? "" : th.textContent.trim(),
    );

    table.classList.add("as-blocks");
    table.querySelectorAll("tbody tr").forEach((row) => {
        [...row.cells].forEach((cell, i) => {
            if (cell.colSpan === 1 && names[i]) cell.dataset.label = names[i];
        });
    });
}

$(document).on("draw.dt", (event) => labelCells(event.target));

$(function () {
    document.querySelectorAll(".log-table").forEach(labelCells);

    // The button of the open page, when it is outside the screen
    const page = document.querySelector(".app-pages .active");
    if (page) page.parentElement.scrollLeft = page.offsetLeft - 60;
});

// Best message for a failed request: field errors first, so a 422 says what to fix
function ajaxError(xhr, fallback = "Server error. Please try again.") {
    const res = xhr.responseJSON || {};

    if (res.errors) return Object.values(res.errors).flat().join("<br>");

    return res.error || res.message || fallback;
}

// Data Create /Update
function storeData(data, url, method, table = "dataTable") {
    toastr.clear();
    showLoader();

    $.ajax({
        url: url,
        type: method,
        data: data,
        success: function (res, status) {
            if (status == "success") {
                toastr.success(res.message);
                $(".createUpdate").modal("hide");
                $(`#${table}`).DataTable().ajax.reload(null, false);
            } else {
                toastr.error(res.message || "An unexpected error occurred");
            }
        },
        error: function (xhr, status, error) {
            toastr.error(ajaxError(xhr));
        },
        complete: function () {
            hideLoader();
        },
    });
}

/**
 * Ask before something happens, in place of the confirm() box of the browser.
 *
 *     if (await ask({ title: "Publish English?", text: "Visitors will see it.", button: "Publish" })) ...
 *
 * danger: true makes the button red, for a step that cannot be undone. Cancel, Escape and a click beside the dialog mean no.
 */
function ask({ title = "Are you sure?", text = "", button = "Continue", danger = false }) {
    const dialog = $(`
        <div class="modal fade" tabindex="-1" role="alertdialog" aria-modal="true" aria-labelledby="askTitle" aria-describedby="askText">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 440px">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-body p-4">
                        <h4 class="fw-bold text-dark mb-2" id="askTitle"></h4>
                        <p class="text-muted mb-4" id="askText"></p>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn rounded-3 px-4" data-yes></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>`);
    const yes = dialog.find("[data-yes]");
    let answer = false;

    // As text, because a question can contain a title that somebody typed
    dialog.find("#askTitle").text(title);
    dialog.find("#askText").text(text).toggleClass("d-none", !text);
    yes.text(button).addClass(danger ? "btn-danger" : "btn-primary");

    return new Promise((resolve) => {
        const modal = new bootstrap.Modal(dialog.appendTo("body")[0]);

        yes.on("click", () => {
            answer = true;
            modal.hide();
        });
        dialog.on("shown.bs.modal", () => {
            if (answer) return modal.hide(); // a click while the dialog was still sliding in
            (danger ? dialog.find("[data-bs-dismiss]") : yes).trigger("focus");
        });
        dialog.on("hidden.bs.modal", () => {
            modal.dispose();
            dialog.remove();
            resolve(answer);
        });
        modal.show();
    });
}

// Data Delete
async function deleteItem(url, token, table = "dataTable") {
    if (!(await ask({ title: "Delete this item?", text: "This cannot be undone.", button: "Delete", danger: true }))) return;

    showLoader();
    toastr.clear();

    try {
        const response = await fetch(url, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN": token,
                Accept: "application/json",
            },
        });

        const res = await response.json();
        hideLoader();

        if (!response.ok) {
            throw new Error(res.message || "An unexpected error occurred");
        }

        toastr.success(res.message);
        $(`#${table}`).DataTable().ajax.reload(null, false);
    } catch (error) {
        hideLoader();
        toastr.error(error.message || "Oops! Something went wrong.");
    }
}

// Status Change
function updateStatus(url, token, table = "dataTable") {
    toastr.clear();
    showLoader();

    $.ajax({
        url: url,
        type: "PATCH",
        data: {
            _token: token,
        },
        success: function (res, status) {
            if (status == "success") {
                $(`#${table}`).DataTable().ajax.reload(null, false);
                toastr.success(res.message);
            } else {
                toastr.error(res.message || "An unexpected error occurred");
            }
        },
        error: function (xhr) {
            toastr.error(ajaxError(xhr));
        },
        complete: function () {
            hideLoader();
        },
    });
}

// Sort Data
function makeSortable() {
    $("#sortableBody")
        .sortable({
            helper: fixHelper,
            cursor: "move",
        })
        .disableSelection();
}

const fixHelper = (e, ui) => {
    ui.children().each(function () {
        $(this).width($(this).width());
    });
    return ui;
};

function sortData(url, token) {
    toastr.clear();
    showLoader();

    const order = [];
    $("#sortableBody tr").each(function (index, element) {
        const id = $(element).attr("id");
        if (id) {
            order.push({
                id: id.replace("row_", ""),
                position: index + 1,
            });
        }
    });

    $.ajax({
        url: url,
        method: "POST",
        data: {
            _token: token,
            order: order,
        },
        success: function (res) {
            toastr.success(res.message);
            $("#dataTable").DataTable().ajax.reload(null, false);
        },
        error: function () {
            toastr.error("Failed to update order.");
        },
        complete: function () {
            hideLoader();
        },
    });
}

/**
 * Filters and pages of a list that is fully on the page (<x-cms.list>).
 *
 * <input data-filter="search"> looks inside data-search of each <tr data-row>;
 * <select data-filter="source"> compares with data-source, and so on for any other name.
 * <button data-set-filter="import" data-value="done"> sets such a filter and clears the others, except those marked
 * data-scope: they also limit the numbers marked data-count above the list, see countRows().
 * <select data-filter="chapter" data-follows="course"> offers only the options whose data-course is the chosen course.
 * The rows per page come from <select data-per-page>; the pages are drawn in [data-pager].
 * The choice is remembered until the browser tab is closed, see rememberFilters().
 */
function filterRows(page = 1) {
    followFilters();
    const rows = $("tr[data-row]");
    const matches = matchingRows();

    const perPage = Number($("[data-per-page]").val()) || 10;
    const pages = Math.ceil(matches.length / perPage);
    page = Math.max(1, Math.min(page, pages)); // a remembered page can be gone
    const first = (page - 1) * perPage;
    rows.addClass("d-none");
    matches.slice(first, first + perPage).removeClass("d-none");

    $("[data-no-match]").toggleClass("d-none", matches.length > 0);
    countRows(rows);
    drawPager(page, pages, first, perPage, matches.length);
    rememberFilters(page);
}

// All rows that match the filters, on every page.
function matchingRows() {
    const filters = $("[data-filter]")
        .map((_, el) => ({ name: el.dataset.filter, value: el.value.toLowerCase().trim() }))
        .get()
        .filter((filter) => filter.value !== "");

    return $("tr[data-row]").filter(function () {
        return filters.every(({ name, value }) => {
            const own = this.dataset[name] || "";
            return name === "search" ? own.includes(value) : own === value;
        });
    });
}

// A filter with data-follows="course" hides the options of other courses, and lets go of a choice that is hidden now.
function followFilters() {
    $("[data-filter][data-follows]").each((_, select) => {
        const name = select.dataset.follows;
        const chosen = $(`[data-filter=${name}]`).val() || "";
        for (const option of select.options) {
            if (option.value !== "") option.hidden = chosen !== "" && option.dataset[name] !== chosen;
        }
        if (select.selectedOptions[0]?.hidden) $(select).val("");
    });
}

// The numbers marked data-count: rows that match the data-scope filters, and that have data-name="value" if given.
function countRows(rows) {
    const scope = $("[data-filter][data-scope]")
        .map((_, el) => ({ name: el.dataset.filter, value: el.value }))
        .get()
        .filter((filter) => filter.value !== "");
    const scoped = rows.filter(function () {
        return scope.every(({ name, value }) => (this.dataset[name] || "") === value);
    });

    $("[data-count]").each((_, el) => {
        const [name, value] = el.dataset.count.split("=");
        const count = name ? scoped.filter((_, row) => (row.dataset[name] || "") === value).length : scoped.length;
        el.textContent = count.toLocaleString("en-US");
    });
}

// Each list has its own memory, and so has each collection on the books screen.
function filterMemoryKey() {
    return `filters:${location.pathname}:${new URLSearchParams(location.search).get("collection_id") || ""}`;
}

function rememberFilters(page) {
    const values = {};
    $("[data-filter]").each((_, el) => (values[el.dataset.filter] = el.value));

    try {
        sessionStorage.setItem(filterMemoryKey(), JSON.stringify({ page, perPage: $("[data-per-page]").val(), values }));
    } catch (e) {} // storage is switched off: the list works without memory
}

// Puts the remembered choice back into the fields, and returns the page to show.
function restoreFilters() {
    let saved = null;
    try {
        saved = JSON.parse(sessionStorage.getItem(filterMemoryKey()));
    } catch (e) {}
    if (!saved) return 1;

    // An option that does not exist any more must not leave the field empty.
    const set = (el, value) => {
        if (el.tagName !== "SELECT" || [...el.options].some((option) => option.value === value)) el.value = value;
    };
    $("[data-filter]").each((_, el) => set(el, saved.values[el.dataset.filter] || ""));
    $("[data-per-page]").each((_, el) => set(el, saved.perPage));

    return saved.page;
}

function drawPager(page, pages, first, perPage, total) {
    $("[data-pager]").toggleClass("d-none", total === 0);
    $("[data-range]").text(`Showing ${first + 1} to ${Math.min(first + perPage, total)} of ${total}`);

    const list = $("[data-pager] ul").empty();
    if (pages < 2) return;

    const add = (text, target, label, state = "") =>
        $(`<li class="page-item ${state}">`)
            .append(
                $('<button type="button" class="page-link">')
                    .text(text)
                    .attr("aria-label", label)
                    .attr("aria-current", state === "active" ? "page" : null)
                    .prop("disabled", state === "disabled")
                    .on("click", () => {
                        filterRows(target);
                        document.querySelector(".cms-list").scrollIntoView({ block: "start" });
                    }),
            )
            .appendTo(list);

    add("‹", page - 1, "Previous page", page === 1 ? "disabled" : "");
    for (let i = 1; i <= pages; i++) add(i, i, `Page ${i}`, i === page ? "active" : "");
    add("›", page + 1, "Next page", page === pages ? "disabled" : "");
}

function clearRowFilters() {
    $("[data-filter]").val("");
    filterRows();
}

$(() => $("tr[data-row]").length && filterRows(restoreFilters()));
$(document).on("input change", "[data-filter], [data-per-page]", () => filterRows());
$(document).on("click", "[data-set-filter]", function () {
    $("[data-filter]:not([data-scope])").val("");
    $(`[data-filter=${this.dataset.setFilter}]`).val(this.dataset.value);
    filterRows();
});

// The on/off switch of a list row: saves without a reload and keeps the "Visible to visitors" number right.
function toggleRow(input, url, token) {
    input.disabled = true;

    $.ajax({
        url: url,
        type: "PATCH",
        data: { _token: token },
        success: function (res) {
            toastr.success(res.message);
            $(input).closest("tr").attr("data-visible", input.checked ? "yes" : "no");
            // Hidden by an import until now: from here on staff decide.
            $(input).closest("td").find("[data-auto-hidden]").remove();

            const counter = $("[data-visible-count]");
            const count = Number(counter.text().replace(/\D/g, "")) + (input.checked ? 1 : -1);
            counter.text(count.toLocaleString("en"));
        },
        error: function (xhr) {
            input.checked = !input.checked;
            toastr.error(ajaxError(xhr, "Failed to update status."));
        },
        complete: function () {
            input.disabled = false;
        },
    });
}

/**
 * Start an import from a button, without a dialog of its own.
 *
 * data-import: the endpoint. data-choice: what to import (JSON). data-after: the page that opens next.
 * data-confirm: a question to ask first (optional).
 */
// The data-choice of an import button, with the ticked [data-choice-extra] boxes of its window (name: value)
function importChoice(button) {
    const choice = JSON.parse(button.dataset.choice || "{}");
    $(button).closest(".modal").find("[data-choice-extra]:checked").each((_, box) => (choice[box.name] = box.value));
    return choice;
}

async function runImport(button) {
    if (button.dataset.confirm && !(await ask({ title: button.textContent.trim() + "?", text: button.dataset.confirm, button: "Import" }))) return;

    const text = button.textContent;
    const next = () => (location.href = button.dataset.after);

    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Starting...';

    $.post(button.dataset.import, {
        ...importChoice(button),
        _token: $('meta[name="csrf-token"]').attr("content"),
    })
        .done(function (response) {
            toastr.success(response.message);
            next();
        })
        .fail(function (xhr) {
            toastr.error(ajaxError(xhr, "The import could not be started."));

            // An import that runs at once and fails has a log too.
            if (xhr.responseJSON && xhr.responseJSON.log_id) {
                setTimeout(next, 3000);
                return;
            }
            button.disabled = false;
            button.textContent = text;
        });
}

/**
 * Publish lessons (lesson list): the window counts, per language, the matching rows whose data-{lang} is "review".
 * The rows need data-id; publishMany() sends their ids and the ticked languages.
 */
function openPublishMany() {
    const rows = matchingRows();
    $("[data-publish-total]").text(rows.length.toLocaleString("en-US"));
    $("[data-publish-lang]").each((_, box) => {
        const count = rows.filter((_, row) => row.dataset[box.value] === "review").length;
        $(`[data-publish-count=${box.value}]`).text(count.toLocaleString("en-US"));
        box.checked = false;
        box.disabled = count === 0;
    });
    bootstrap.Modal.getOrCreateInstance(document.getElementById("publishModal")).show();
}

function publishMany(button) {
    const languages = $("[data-publish-lang]:checked").map((_, box) => box.value).get();
    if (!languages.length) return toastr.warning("Please choose at least one language.");

    const text = button.textContent;
    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Publishing...';

    $.ajax({
        url: button.dataset.publish,
        method: "PATCH",
        data: {
            lesson_ids: matchingRows().map((_, row) => row.dataset.id).get(),
            languages,
            _token: $('meta[name="csrf-token"]').attr("content"),
        },
    })
        .done((response) => {
            toastr.success(response.message);
            setTimeout(() => location.reload(), 1000);
        })
        .fail((xhr) => {
            toastr.error(ajaxError(xhr, "The lessons could not be published."));
            button.disabled = false;
            button.textContent = text;
        });
}

/**
 * "Import all" in a window of import buttons: runs each data-import button of the window, one after the other,
 * then opens data-after. A failed course does not stop the others; its log tells what went wrong.
 */
async function importAll(button) {
    const buttons = [...button.closest(".modal").querySelectorAll("[data-import]")];
    if (!(await ask({ title: "Import all?", text: `All ${buttons.length} courses are imported one after the other. This can take some minutes.`, button: "Import" }))) return;

    const all = [button, ...buttons];
    all.forEach((el) => (el.disabled = true));
    let failed = 0;

    for (const [i, el] of buttons.entries()) {
        button.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> ${i + 1} of ${buttons.length}`;
        el.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            await $.post(el.dataset.import, {
                ...importChoice(el),
                _token: $('meta[name="csrf-token"]').attr("content"),
            });
            el.textContent = "Done";
        } catch (xhr) {
            failed++;
            el.textContent = "See log";
        }
    }

    if (failed) toastr.warning(`${failed} of ${buttons.length} imports need attention.`);
    else toastr.success("All courses imported.");
    setTimeout(() => (location.href = button.dataset.after), 1500);
}

/**
 * Import one collection from the details of a log (data-import, data-choice as in runImport()).
 * Books are imported at once: the answer replaces the button. Chapters and hadiths go on in the background: the log opens again.
 */
function importOne(button) {
    const text = button.textContent;
    // The list behind the window has a new row when the answer names a log. A check that found nothing has none.
    const reloadLater = (response) => {
        if (response && response.log_id) {
            $(button).closest(".modal").off("hidden.bs.modal.log").on("hidden.bs.modal.log", () => location.reload());
        }
    };

    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Checking...';

    $.post(button.dataset.import, {
        ...JSON.parse(button.dataset.choice),
        _token: $('meta[name="csrf-token"]').attr("content"),
    })
        .done(function (response, status, xhr) {
            if (xhr.status === 202) {
                toastr.success(response.message);
                setTimeout(() => location.reload(), 1000);
                return;
            }

            const found = response.new_count + response.updated_count;
            reloadLater(response);
            $(button).replaceWith(
                $('<span class="small text-nowrap">')
                    .addClass(found ? "text-success" : "text-muted")
                    .text(found ? `${response.new_count} new, ${response.updated_count} updated` : "Still nothing at the source"),
            );
        })
        .fail(function (xhr) {
            toastr.error(ajaxError(xhr, "The import could not be started."));
            reloadLater(xhr.responseJSON);
            button.disabled = false;
            button.textContent = text;
        });
}

// Count the imported hadiths again, and show the page with the new numbers
function resetCounts(button) {
    const content = button.innerHTML;

    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Counting...';

    $.post(button.dataset.url, { _token: $('meta[name="csrf-token"]').attr("content") })
        .done(function (response) {
            toastr.success(response.message);
            setTimeout(() => location.reload(), 1000);
        })
        .fail(function (xhr) {
            toastr.error(ajaxError(xhr, "The counts could not be reset."));
            button.disabled = false;
            button.innerHTML = content;
        });
}

/**
 * Select boxes: a button with a list that can be searched, in front of the real <select>.
 *
 * The <select> stays in the page and keeps the value, so forms, onchange and .val() work as always.
 * data-label="Status" makes the button say "Status: All". Not for .form-select-sm and multiple.
 */
const SELECT_BOXES = "select:is(.form-select, .form-control):not(.form-select-sm, [multiple])";
const SELECT_SEARCH_FROM = 9; // choices, before a list gets a search field
let openSelect = null; // { select, close } of the open list

// "Jami` at-Tirmidhi" becomes "jami at tirmidhi": signs and accents are not needed to find a name
function searchText(text) {
    return text
        .normalize("NFD")
        .replace(/[\p{M}`'’‘ʿʾ]/gu, "")
        .toLowerCase()
        .replace(/[^\p{L}\p{N}]+/gu, " ")
        .trim();
}

// Make the button, or bring it up to date: text, classes, state and place
function selectBox(select) {
    if (!select.selectButton) {
        const button = document.createElement("button");
        button.type = "button";
        button.setAttribute("aria-haspopup", "listbox");
        button.setAttribute("aria-expanded", "false");
        button.addEventListener("click", () => openSelectList(select));
        button.addEventListener("keydown", (event) => {
            if (!["ArrowDown", "ArrowUp"].includes(event.key)) return;
            event.preventDefault();
            openSelectList(select);
        });

        select.selectButton = button;
        select.tabIndex = -1;
        select.classList.add("select-native");
        select.addEventListener("focus", () => button.focus()); // a click on its label
        select.addEventListener("change", () => selectBox(select));

        // select.value = "..." in a script gives no event
        const native = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, "value");
        Object.defineProperty(select, "value", {
            configurable: true,
            get: () => native.get.call(select),
            set: (value) => {
                native.set.call(select, value);
                selectBox(select);
            },
        });
    }

    const button = select.selectButton;
    const option = select.options[select.selectedIndex];
    const label = select.dataset.label;
    const text = label && option?.value === "" && !option.disabled ? "All" : option?.text || "";
    const name = label || select.getAttribute("aria-label") || select.labels?.[0]?.textContent.trim() || "";

    button.className = `${select.className} form-select select-button`.replace(/\b(select-native|form-control)\b/g, "");
    button.style.cssText = select.style.cssText;
    button.disabled = select.disabled;
    button.setAttribute("aria-label", name ? `${name}: ${text}` : text);

    const content = document.createElement("span");
    content.textContent = text;
    if (label) {
        const prefix = document.createElement("span");
        prefix.className = "select-label";
        prefix.textContent = `${label}: `;
        button.replaceChildren(prefix, content);
    } else {
        button.replaceChildren(content);
    }

    if (select.nextElementSibling !== button) select.after(button);
}

function openSelectList(select) {
    const wasOpen = openSelect?.select === select;
    openSelect?.close();
    if (wasOpen || select.disabled) return;

    const button = select.selectButton;
    const options = [...select.options].filter((option) => !option.disabled && !option.hidden);
    const hasSearch = options.length >= SELECT_SEARCH_FROM;
    const isPhone = window.matchMedia("(max-width: 767.98px)").matches;

    // Beside the button, so that it stays inside its dialog. "popover" puts it above everything, and nothing cuts it off.
    const box = document.createElement("div");
    box.className = "select-list";
    box.setAttribute("popover", "manual");
    box.innerHTML = `
        <input type="text" class="select-search" placeholder="Search" aria-label="Search" autocomplete="off"
            role="combobox" aria-expanded="true" aria-controls="select-options">
        <ul id="select-options" role="listbox" tabindex="-1"></ul>`;
    const search = box.querySelector("input");
    const list = box.querySelector("ul");
    if (!hasSearch) search.remove();
    const focused = hasSearch && !isPhone ? search : list; // on a phone the keyboard would cover the list

    let shown = [];
    let current = -1;

    const mark = (index) => {
        shown[current]?.item.classList.remove("is-current");
        current = Math.max(0, Math.min(index, shown.length - 1));
        const item = shown[current]?.item;
        item?.classList.add("is-current");
        item?.scrollIntoView({ block: "nearest" });
        [search, list].forEach((el) => (item ? el.setAttribute("aria-activedescendant", item.id) : el.removeAttribute("aria-activedescendant")));
    };

    const draw = () => {
        const words = searchText(search.value).split(" ").filter(Boolean);
        let group = null;
        shown = [];
        list.replaceChildren();

        options.forEach((option, i) => {
            const text = searchText(option.text);
            if (!words.every((word) => text.includes(word))) return;

            const parent = option.parentElement.tagName === "OPTGROUP" ? option.parentElement : null;
            if (parent && parent !== group) {
                const heading = document.createElement("li");
                heading.className = "select-group";
                heading.setAttribute("role", "presentation");
                heading.textContent = parent.label;
                list.append(heading);
            }
            group = parent;

            const item = document.createElement("li");
            item.id = `select-option-${i}`;
            item.className = "select-option";
            item.setAttribute("role", "option");
            item.setAttribute("aria-selected", option.selected);
            item.textContent = option.text;
            item.addEventListener("click", () => choose(option));
            list.append(item);
            shown.push({ option, item });
        });

        if (!shown.length) {
            const empty = document.createElement("li");
            empty.className = "select-group";
            empty.textContent = "Nothing found";
            list.append(empty);
        }
        current = -1;
        mark(words.length ? 0 : shown.findIndex(({ option }) => option.selected));
    };

    const choose = (option) => {
        const changed = !option.selected;
        option.selected = true;
        close();
        button.focus();
        if (changed) select.dispatchEvent(new Event("change", { bubbles: true }));
    };

    // Phones: at the bottom, above the keyboard. Else below the button, or above it when there is more room.
    const place = () => {
        if (!button.isConnected) return close();

        const view = window.visualViewport;
        if (isPhone) {
            const keyboard = view ? Math.max(0, window.innerHeight - view.height - view.offsetTop) : 0;
            box.style.bottom = `${keyboard}px`;
            box.style.maxHeight = `${Math.min(window.innerHeight * 0.75, (view?.height || window.innerHeight) - 20)}px`;
            return;
        }

        const rect = button.getBoundingClientRect();
        const below = window.innerHeight - rect.bottom - 12;
        const above = rect.top - 12;
        const isAbove = below < 260 && above > below;
        box.style.minWidth = `${Math.min(Math.max(rect.width, 220), window.innerWidth - 16)}px`;
        box.style.maxHeight = `${Math.min(isAbove ? above : below, 380)}px`;
        box.style.left = `${Math.max(8, Math.min(rect.left, window.innerWidth - box.offsetWidth - 8))}px`;
        box.style.top = isAbove ? "auto" : `${rect.bottom + 4}px`;
        box.style.bottom = isAbove ? `${window.innerHeight - rect.top + 4}px` : "auto";
    };

    const clickOutside = (event) => {
        if (box.contains(event.target)) return;
        close();
        // The same tap must not open the list again, or on a phone press what is behind the list.
        if (isPhone || button.contains(event.target)) {
            event.preventDefault();
            event.stopPropagation();
        }
    };

    const onScroll = (event) => !box.contains(event.target) && place();

    function close() {
        document.removeEventListener("click", clickOutside, true);
        document.removeEventListener("scroll", onScroll, true);
        window.removeEventListener("resize", place);
        window.visualViewport?.removeEventListener("resize", place);
        box.remove();
        button.setAttribute("aria-expanded", "false");
        openSelect = null;
    }

    box.addEventListener("keydown", (event) => {
        const steps = { ArrowDown: current + 1, ArrowUp: current - 1, PageDown: current + 8, PageUp: current - 8 };

        if (event.key in steps) {
            mark(steps[event.key]);
        } else if (event.key === "Enter" || (event.key === " " && event.target === list)) {
            if (shown[current]) choose(shown[current].option);
        } else if (event.key === "Escape") {
            close();
            button.focus();
        } else {
            if (event.key === "Tab") close();
            return;
        }
        // Enter must not send the form, and Escape must not close the dialog behind the list.
        event.preventDefault();
        event.stopPropagation();
    });
    search.addEventListener("input", (event) => {
        event.stopPropagation();
        draw();
    });

    button.after(box);
    button.setAttribute("aria-expanded", "true");
    openSelect = { select, close };
    box.showPopover?.();
    place();
    draw();
    place(); // the width is known now
    focused.focus({ preventScroll: true });

    document.addEventListener("click", clickOutside, true);
    document.addEventListener("scroll", onScroll, true);
    window.addEventListener("resize", place);
    window.visualViewport?.addEventListener("resize", place);
}

// $(select).val("...") in a script gives no event either
const setSelectValue = $.valHooks.select.set;
$.valHooks.select.set = function (select, value) {
    const result = setSelectValue(select, value);
    if (select.selectButton) selectBox(select);
    return result;
};

$(function () {
    const update = () => document.querySelectorAll(SELECT_BOXES).forEach(selectBox);
    update();

    // New and moved selects, new options, and a changed class, style or state
    new MutationObserver((mutations) => {
        const selects = new Set();
        mutations.forEach(({ target, type, addedNodes }) => {
            const owner = target.closest?.("select");
            if (owner) selects.add(owner);
            if (type === "childList" && !owner) {
                addedNodes.forEach((node) => {
                    if (node.matches?.("select")) selects.add(node);
                    node.querySelectorAll?.("select").forEach((select) => selects.add(select));
                });
            }
        });
        selects.forEach((select) => select.isConnected && select.matches(SELECT_BOXES) && selectBox(select));
    }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ["class", "style", "disabled"] });

    document.addEventListener("reset", () => setTimeout(update)); // after the reset itself
    window.addEventListener("pageshow", update); // the browser can put back an earlier choice
});

/**
 * Sends a change as JSON, shows the answer and loads the page again (or does "after").
 * data-... of forms with lists inside, such as a quiz question, cannot be sent by storeData().
 */
function saveChange(url, method, data = {}, after = () => location.reload()) {
    toastr.clear();
    showLoader();

    return $.ajax({
        url: url,
        type: method,
        data: JSON.stringify(data),
        contentType: "application/json",
        headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"), Accept: "application/json" },
    })
        .done(function (res) {
            toastr.success(res.message);
            setTimeout(after, 500);
        })
        .fail(function (xhr) {
            hideLoader();
            toastr.error(ajaxError(xhr));
        });
}

// Moves a chapter or lesson one place up (-1) or down (1). The neighbours are the [data-sort-id] in the same [data-sort-list].
function moveItem(button, step) {
    const item = button.closest("[data-sort-id]");
    const list = item.closest("[data-sort-list]");
    const items = [...list.children].filter((el) => el.dataset.sortId);
    const from = items.indexOf(item);
    const to = from + step;

    if (to < 0 || to >= items.length) return;

    items.splice(to, 0, items.splice(from, 1)[0]);
    saveChange(list.dataset.sortUrl, "POST", items.map((el, i) => ({ id: el.dataset.sortId, sort: i + 1 })));
}

// Asks data-question, deletes data-url and loads the page again
async function removeItem(button) {
    const word = button.textContent.trim(); // "Delete" or "Remove"

    if (await ask({ title: button.dataset.question, text: "This cannot be undone.", button: word, danger: true })) saveChange(button.dataset.url, "DELETE");
}
