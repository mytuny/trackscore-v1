/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
import '../node_modules/bootstrap/dist/css/bootstrap.min.css';
import '../node_modules/bootstrap-icons/font/bootstrap-icons.css';
import "toastify-js/src/toastify.css";
import './styles/quick-website.css';
// import './styles/app.css';
import './scss/app.scss';

// Need jQuery? Install it with "yarn add jquery", then uncomment to import it.
import $ from 'jquery';
import 'bootstrap';
import 'block-ui';
import Toastify from 'toastify-js';
import copy from 'copy-to-clipboard';
import Feedback from '@betahuhn/feedback-js';
/* Import TinyMCE */
import tinymce from 'tinymce';
/* Default icons are required for TinyMCE 5.3 or above */
import 'tinymce/icons/default';
/* A theme is also required */
import 'tinymce/themes/silver';
/* Import the skin */
import 'tinymce/skins/ui/oxide/skin.min.css';
import 'tinymce/models/dom/model';
/* Import the plugins */
import 'tinymce/plugins/emoticons';
import 'tinymce/plugins/emoticons/js/emojis';
import 'tinymce/plugins/table';
import 'tinymce/plugins/fullscreen';
import 'tinymce/plugins/preview';

/** OWL Carousel */
import './plugins/owl-carousel/css/owl.carousel.min.css';
import './plugins/owl-carousel/css/owl.theme.default.css';
import './plugins/owl-carousel/js/owl.carousel';

$('.form-score').on('submit', function (event) {
    event.preventDefault();
    var $form = $(this);
    var value = $form.find('.form-score_value').val();
    // Validation
    if (value == '' || !$.isNumeric(value)) return false;
    $form.find('.increment-input-submit').attr('disabled', 'disabled');
    // Send
    var data = {value: value};
    $.post($form.attr('action'), data, function(response) {
        $('#sp-'+response.playerId).text(response.score);
        savedInput($('#sp-'+response.playerId));
        $form.find('.increment-input-submit').removeAttr('disabled');
    })
    .fail(function () {
        // TODO: Handle request error when updating score
        alert("Something went wrong!");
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

$('.clip-button').on('click', function(event) {
    var target = $(this).data('clipboard-target');console.log(target);
    copy($(target).val());
    Toastify({text: "Copied!", className: "alert-success"}).showToast();
});

$(document).ready(function() {
    if ($('#myboards').length) {
        $.blockUI();
    
        var myBoards = localStorage.getItem('boards');
        myBoards = (myBoards !== null) ? myBoards.split(',') : [];

        var scoreboards = localStorage.getItem('scoreboards');
        scoreboards = (scoreboards !== null) ? scoreboards.split(',') : [];
        
        $.ajax({
            url: '/api/myboards',
            type: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({boards: myBoards, scoreboards: scoreboards}),
        })
        .done(function(response) {
            if (Array.isArray(response) && response.length > 0) {
                $('#myboards').html('');
                $.each(response, function(i, board) {
                    if (board.uuidAdmin && board.title && board.createdAt) {
                        $('#myboards').append('<tr><td><a href="'+board.path+'">'+board.title+'</a></td><td>'+board.type+'</td><td>'+formatDate(board.createdAt)+'</td></tr>');
                    }
                });
            } else {
                if ($('#is-authenticated').val() == false) {
                    $('#alert-no-boards').show();
                }
            }
        })
        .always(function() {
            $.unblockUI();
        });
    }

    $('.increment-input-value').on('click', function (event) {
        var btn = $(this);
        var input = btn.parent().find('input[type=text]');
        var val = parseFloat(input.val()) + parseInt(btn.data('increment-value'));
        input.val(val);
    });

    // OWL-CAROUSAL
    $('.owl-carousel').owlCarousel({
        items: 3,
        loop:true,
        nav:false,
        dot:true,
        autoplay: true,
        slideTransition: 'linear',
        autoplayHoverPause: true,
        responsive:{
            0:{
                items:1
            },
            600:{
                items:2
            },
            1000:{
                items:3
            }
        }
    });

    if ( $('#quick-question').length && 
        (localStorage.getItem('question') === null || localStorage.getItem('question') != $('#quick-question').text()) 
        ) {
        $('#quick-question').show();$('#quick-question').text().length;
    }

});

tinymce.init({
    selector: '.editor',
    menubar: false,
    statusbar: false,
    height: 200,
    plugins: [
        'fullscreen', 'emoticons', 'table', 'preview'
    ],
    toolbar: 'undo redo | styles | bold italic | forecolor backcolor emoticons | table alignleft aligncenter alignright alignjustify | ' +
    'bullist numlist outdent indent | preview fullscreen '
});

var dirtyInput = function () {
    var input = $(this).parent().find('input.form-score_value');
    cleanValidationClass(input);
    input.addClass('is-invalid');
    input.parent().find('invalid-feedback').show();
};

var savedInput = function (elem) {
    var input = elem || $(this).parent().find('input.form-score_value');
    cleanValidationClass(input);
    input.addClass('is-valid');
}

$('input.form-score_value').on('keyup', dirtyInput);
$('button.increment-input-value').on('click', dirtyInput);

$('#btn-import-csv-add-round').on('click', function (e) {
    var html = $('#import-csv-first-round-container').clone();
    var currCount = parseInt($(this).data('round-count'));
    html.find('.round-count').text(currCount + 1);
    html.find('.form-group').append('<button type="button" class="btn btn-xs btn-outline-danger btn-close" aria-label="Close">X</button>');
    html.find('.btn-close').on('click', function (e) {
        $(this).parent().parent().remove();
    });
    html.appendTo('#import-csv-more-rounds-container');
    $(this).data('round-count', currCount + 1);
});

$('#btn-board-choose-type--classic').on('click', function (e) {
    $('#btn-board-choose-type--with-rounds').removeClass('btn-primary');
    $('#btn-board-choose-type--with-rounds').addClass('btn-outline-primary');
    $(this).addClass('btn-primary');
    $(this).removeClass('btn-outline-primary');
    $('input[type="radio"]').not(':checked').prop("checked", true);
});

$('#btn-board-choose-type--with-rounds').on('click', function (e) {
    $('#btn-board-choose-type--classic').removeClass('btn-primary');
    $('#btn-board-choose-type--classic').addClass('btn-outline-primary');
    $(this).addClass('btn-primary');
    $(this).removeClass('btn-outline-primary');
    $('input[type="radio"]').not(':checked').prop("checked", true);
});

$('#quick-question').on('click', function (e) {
    $('#quick-question-modal').modal('show');
});

$('#btn-submit-quick-question').on('click', function () {
    const question = $('#quick-question').text();
    const answer = $('#quick-answer').val();

    if (answer == '' || answer.length <= 3) {
        $('#quick-answer').addClass('is-invalid');
        return false;
    }

    $('#quick-question').html('Thank you! 🤩');
    localStorage.setItem('question', question);

    $.post('/api/quick-answer', {question: question, answer: answer});
    $('#quick-question-modal').modal('hide');
});



/** Helper Functions
 */

function cleanValidationClass(elem) {
    elem.removeClass('is-valid'); elem.removeClass('is-invalid');
}

function formatDate(date) {
    var d = new Date(Date.parse(date));
    return [d.getFullYear(), d.getMonth()+1, d.getDate()].join('-');
}

function incrementInputValue(input, value) {
    $(input).val($(input).val()+value);
}
