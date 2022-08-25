/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
import '../node_modules/bootstrap/dist/css/bootstrap.min.css';
import "toastify-js/src/toastify.css";
import './styles/app.css';

// Need jQuery? Install it with "yarn add jquery", then uncomment to import it.
import $ from 'jquery';
import 'bootstrap';
import 'block-ui';
import Toastify from 'toastify-js';
import copy from 'copy-to-clipboard';
import Feedback from '@betahuhn/feedback-js';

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

$('#feedback-btn-submit').on('click', function(event) {
    $('#form-feedback').trigger('submit');
});

$('#form-feedback').on('submit', function(event) {
    event.preventDefault();
    
    var labelsChecked = $("input[name='labels']:checked",this);
    var labels = '';
    if (labelsChecked) {
        var labelsArray = [];
        $.each(labelsChecked, function(i, elem) {
            labelsArray.push($(elem).val());
        });
        labels = labelsArray.join(',');
    }

    var email = $("input[name='feedback-email']",this).val();
    var message = $("textarea[name='feedback-message']",this).val();

    if (message == '') {
        $("textarea[name='feedback-message']",this).addClass('is-invalid');
        return false;
    }

    var data = {labels: labels, email: email, message: message};
    
    $('#feedbackModal .modal-content').block({ message: 'Sending...' });

    $.ajax({
        url: $(this).attr('action'),
        type: $(this).attr('method'),
        contentType: 'application/json',
        data: JSON.stringify(data),
    })
    .done(function() {
        $.each(labelsChecked, function(i,e) {
            $(e).prop('checked', false);
        });
        $("input[name='feedback-email']").val('');
        $("textarea[name='feedback-message']").val('');
        $('#feedbackModal').modal('hide');
        Toastify({text: "Thank you!", className: "alert-success"}).showToast();
    })
    .fail(function() {
        Toastify({text: "Something went wrong!", className: "alert-danger"}).showToast();
    })
    .always(function() {
        $('#feedbackModal .modal-content').unblock();
    });
});

$("textarea[name='feedback-message']").on('focusin', function() {
    $(this).removeClass('is-invalid');
});

$('.clip-button').on('click', function(event) {
    var target = $(this).data('clipboard-target');console.log(target);
    copy($(target).val());
    Toastify({text: "Copied!", className: "alert-success"}).showToast();
});


$(document).ready(function() {
    if ($('#myboards').length) {
        $.blockUI();
    
        var myBoards = localStorage.getItem('leaderboards');
        myBoards = (myBoards !== null) ? myBoards.split(',') : [];
        
        $.ajax({
            url: '/ajax/myboards',
            type: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({boards: myBoards}),
        })
        .done(function(response) {
            if (Array.isArray(response) && response.length > 0) {
                $('#myboards').html('');
                $.each(response, function(i, board) {
                    if (board.uuidAdmin && board.title && board.createdAt) {
                        $('#myboards').append('<tr><td><a href="/leaderboard/'+board.uuidAdmin+'">'+board.title+'</a></td><td>'+formatDate(board.createdAt)+'</td></tr>');
                    }
                });
            } else {
                $('#alert-no-boards').show();
            }
        })
        .always(function() {
            $.unblockUI();
        });
    }

    new Feedback({ endpoint: '/feedback', emailField: true }).renderButton();
});


function formatDate(date) {
    var d = new Date(Date.parse(date));
    return [d.getFullYear(), d.getMonth()+1, d.getDate()].join('-');
} 