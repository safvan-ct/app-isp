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

// Data Delete
async function deleteItem(url, token, table = "dataTable") {
    if (!confirm("Are you sure you want to delete this item?")) return;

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
 * <button data-set-filter="import" data-value="done"> sets such a filter.
 * The rows per page come from <select data-per-page>; the pages are drawn in [data-pager].
 * The choice is remembered until the browser tab is closed, see rememberFilters().
 */
function filterRows(page = 1) {
    const filters = $("[data-filter]")
        .map((_, el) => ({ name: el.dataset.filter, value: el.value.toLowerCase().trim() }))
        .get()
        .filter((filter) => filter.value !== "");

    const rows = $("tr[data-row]");
    const matches = rows.filter(function () {
        return filters.every(({ name, value }) => {
            const own = this.dataset[name] || "";
            return name === "search" ? own.includes(value) : own === value;
        });
    });

    const perPage = Number($("[data-per-page]").val()) || 10;
    const pages = Math.ceil(matches.length / perPage);
    page = Math.max(1, Math.min(page, pages)); // a remembered page can be gone
    const first = (page - 1) * perPage;
    rows.addClass("d-none");
    matches.slice(first, first + perPage).removeClass("d-none");

    $("[data-no-match]").toggleClass("d-none", matches.length > 0);
    drawPager(page, pages, first, perPage, matches.length);
    rememberFilters(page);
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
    $("[data-filter]").val("");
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
function runImport(button) {
    if (button.dataset.confirm && !confirm(button.dataset.confirm)) return;

    const text = button.textContent;
    const next = () => (location.href = button.dataset.after);

    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Starting...';

    $.post(button.dataset.import, {
        ...JSON.parse(button.dataset.choice || "{}"),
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
