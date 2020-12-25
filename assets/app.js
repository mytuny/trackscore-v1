/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
import '../node_modules/bootstrap/dist/css/bootstrap.min.css';
import './styles/app.css';

// Need jQuery? Install it with "yarn add jquery", then uncomment to import it.
import $ from 'jquery';

$('.form-score').on('submit', function (event) {
    event.preventDefault();
    var $form = $(this);
    var operation = $form.find('.form-score_operation').val();
    var value = $form.find('.form-score_value').val();
    // Send
    var data = {
        operation: operation,
        value: value
    };
    $.post($form.attr('action'), data, function(response) {
        $('#sp-'+response.playerId).text(response.score);
    });
});

$('#share-copy1').on('click', function() {
    copyToClipboard('share-link1');
    $('#alert-copied').show().delay(5000).fadeOut();
});

$('#share-copy2').on('click', function() {
    copyToClipboard('share-link2');
    $('#alert-copied').show().delay(5000).fadeOut();
});

function copyToClipboard(elemId) {
    if( !elemId ) return;
    var elem = document.getElementById(elemId);
    /* Select the text field */
    elem.select();
    elem.setSelectionRange(0, 99999); /* For mobile devices */
    /* Copy the text inside the element */
    document.execCommand("copy");
}
