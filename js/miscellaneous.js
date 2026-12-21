// Purpose        collection of javascript functions
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

function hide(id) {
    var el = document.getElementById(id);
    if (el) $(el).hide();
}

function display(id) {
    var el = document.getElementById(id);
    if (el) $(el).show();
}

// put the given html string into the specified div
function setInnerHtml(html, id) {
  if (!id) return;
  var el = document.getElementById(id);
  if (el) $(el).html(html);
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
