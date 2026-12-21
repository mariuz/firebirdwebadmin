// Purpose        collection of javascript functions
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

function hide(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = 'none';
}

function display(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = '';
}

// put the given html string into the specified div
function setInnerHtml(html, id) {
    if (!id) return;
    var el = document.getElementById(id);
    if (el) el.innerHTML = html;
}

// find and return the value of the selected element in a selectlist
function selectedElement(source) {
    return source.options[source.selectedIndex].value;
}

// request and display the accociated values for a foreign key from the watchtable panel
function requestFKValues(table, column, value) {
    const url = new URL(php_xml_http_request_server_url, window.location.href);
    const body = new URLSearchParams();
    body.append('f', 'fk_values');
    const params = [table, column, value];
    params.forEach((param, i) => {
        body.append(`p${i}`, param);
    });

    fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-CSRF-Token': typeof php_csrf_token === 'string' ? php_csrf_token : ''
        },
        body: body.toString()
    })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(html => {
            displayFKValues(html);
        })
        .catch(error => {
            console.error('There has been a problem with your fetch operation:', error);
        });
}

function displayFKValues(html) {
    setInnerHtml(html, 'fk');
    display('fk');
}

function detailPrefix(type) {

    switch (type) {

    case 'table':

        return 't';

        break;

    case 'view':

        return 'v';

        break;

    case 'trigger':

        return 'r';

        break;

    case 'procedure':

        return 'p';

        break;

    default:

        return '';

    }

}



// A modern fetch-based replacement for the old XMLHttpRequestClient.Request

function doRequest(handler, handler_parameters, callback, callback_parameters) {
    const url = new URL(php_xml_http_request_server_url, window.location.href);
    const body = new URLSearchParams();
    body.append('f', handler);
    handler_parameters.forEach((param, i) => {
        body.append(`p${i}`, param);
    });

    fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-CSRF-Token': typeof php_csrf_token === 'string' ? php_csrf_token : ''
        },
        body: body.toString()
    })
        .then(response => {
            if (!response.ok) {
                throw new Error(`Network response was not ok for handler: ${handler}`);
            }
            return response.text();
        })
        .then(textResponse => {
            if (!callback) return;
            const allowedCallbacks = {
                setInnerHtml: setInnerHtml,
                putSqlBuffer: typeof putSqlBuffer === 'function' ? putSqlBuffer : null
            };
            const callbackFn = allowedCallbacks[callback];
            if (typeof callbackFn === 'function') {
                callbackFn(textResponse, ...callback_parameters);
            } else {
                console.error(`Callback function "${callback}" not allowed or not found.`);
            }
        })
        .catch(error => {
            console.error('There has been a problem with your fetch operation:', error);
        });
}

// Delegated event listeners replacing legacy inline onClick / onChange / javascript: handlers
document.addEventListener('click', function (event) {
    const el = event.target.closest('[data-action]');
    if (!el) return;

    const action = el.dataset.action;
    switch (action) {
        case 'close-window':
            window.close();
            break;
        case 'hide-parent':
            if (el.parentNode && el.parentNode.id) {
                hide(el.parentNode.id);
            }
            break;
        case 'hide':
            event.preventDefault();
            if (el.dataset.target) {
                hide(el.dataset.target);
            }
            break;
        case 'close-panel':
            event.preventDefault();
            if (typeof requestClosedPanel === 'function') {
                requestClosedPanel(el.dataset.panelIdx);
            }
            break;
        case 'detail-open':
            event.preventDefault();
            if (typeof requestDetail === 'function') {
                requestDetail(el.dataset.type, el.dataset.name, el.dataset.title);
            }
            break;
        case 'detail-close':
            event.preventDefault();
            if (typeof closeDetail === 'function') {
                closeDetail(el.dataset.type, el.dataset.target, el.dataset.name, el.dataset.title);
            }
            break;
        case 'comment-area':
            event.preventDefault();
            if (typeof requestCommentArea === 'function') {
                requestCommentArea(el.dataset.type, el.dataset.name);
            }
            break;
        case 'column-config':
            event.preventDefault();
            if (typeof requestColumnConfigForm === 'function') {
                requestColumnConfigForm(el.dataset.fkTable, el.dataset.table, el.dataset.column, el.dataset.target);
            }
            break;
        case 'fk-values':
            event.preventDefault();
            requestFKValues(el.dataset.fkTable, el.dataset.fkCol, el.dataset.fkVal);
            break;
        case 'unmark-watchtable':
            if (typeof mwt !== 'undefined' && mwt && typeof mwt.unmarkAll === 'function') {
                mwt.unmarkAll();
            }
            break;
        case 'clear-sql-script':
            if (document.sql_enter_form && document.sql_enter_form.sql_script) {
                document.sql_enter_form.sql_script.value = '';
            }
            if (window.editor) {
                window.editor.setValue('');
                window.editor.save();
            }
            break;
        case 'check-col-constraint':
            if (typeof checkColConstraint === 'function' && el.dataset.form) {
                checkColConstraint(document.forms[el.dataset.form], el.name, el.dataset.idx);
            }
            break;
    }
});

document.addEventListener('change', function (event) {
    const el = event.target.closest('[data-action]');
    if (!el) return;

    const action = el.dataset.action;
    switch (action) {
        case 'adjust-collation': {
            const form = el.dataset.form ? document.forms[el.dataset.form] : null;
            const idx = el.dataset.idx || '';
            if (form && typeof adjustCollation === 'function') {
                adjustCollation(form.elements['cd_def_charset' + idx], form.elements['cd_def_collate' + idx]);
            }
            break;
        }
        case 'request-table-columns':
            if (typeof requestTableColumns === 'function') {
                requestTableColumns(selectedElement(el), el.dataset.target, el.dataset.restriction);
            }
            break;
        case 'systable-filter-fields':
            if (typeof getFilterFields === 'function') {
                getFilterFields(selectedElement(el));
            }
            break;
        case 'systable-filter-values':
            if (typeof getFilterValues === 'function') {
                getFilterValues(el.dataset.table, selectedElement(el));
            }
            break;
        case 'export-format':
            if (typeof replaceExportFormatOptions === 'function') {
                replaceExportFormatOptions(el.value);
            }
            break;
        case 'export-source':
            if (typeof setExportSource === 'function') {
                setExportSource(el.value);
            }
            break;
        case 'export-target':
            if (el.value === 'screen') {
                hide('dt_export_filename_span');
            } else {
                display('dt_export_filename_span');
            }
            if (typeof setExportTarget === 'function') {
                setExportTarget(el.value);
            }
            break;
    }
});
