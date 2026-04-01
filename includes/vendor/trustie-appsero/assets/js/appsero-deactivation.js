(function($) {
    $(function() {
        var modal = $( '#' + trustieAppseroDeactivation.slug + '-wd-dr-modal' );
        var deactivateLink = '';

        // Open modal
        $( '#the-list' ).on( 'click', 'a.' + trustieAppseroDeactivation.slug + '-deactivate-link', function( e ) {
            e.preventDefault();

            modal.addClass( 'modal-active' );
            deactivateLink = $( this ).attr( 'href' );
            modal.find( 'a.dont-bother-me' ).attr( 'href', deactivateLink ).css( 'float', 'left' );
        });

        // Close modal; Cancel
        modal.on( 'click', 'button.wd-dr-cancel-modal', function( e ) {
            e.preventDefault();
            modal.removeClass( 'modal-active' );
        });

        // Reason change
        modal.on( 'click', 'input[type="radio"]', function() {
            var parent = $( this ).parents( 'li' );
            var isCustomReason = parent.data( 'customreason' );
            var inputValue = $( this ).val();

            if ( isCustomReason ) {
                $( 'ul.wd-de-reasons.wd-de-others-reasons li' ).removeClass( 'wd-de-reason-selected' );
            } else {
                $( 'ul.wd-de-reasons li' ).removeClass( 'wd-de-reason-selected' );

                if ( "other" !== inputValue ) {
                    $( 'ul.wd-de-reasons.wd-de-others-reasons' ).css( 'display', 'none' );
                }
            }

            // Show if has custom reasons
            if ( "other" === inputValue ) {
                $( 'ul.wd-de-reasons.wd-de-others-reasons' ).css( 'display', 'flex' );
            }

            parent.addClass( 'wd-de-reason-selected' );
            $( '.wd-dr-modal-reason-input' ).show();

            $( '.wd-dr-modal-reason-input textarea' ).attr( 'placeholder', parent.data( 'placeholder' ) ).focus();
        });

        // Submit response
        modal.on( 'click', 'button.wd-dr-submit-modal', function( e ) {
            e.preventDefault();

            var button = $( this );

            if ( button.hasClass( 'disabled' ) ) {
                return;
            }

            var $radio = $( 'input[type="radio"]:checked', modal );
            var $input = $( '.wd-dr-modal-reason-input textarea' );

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    nonce: trustieAppseroDeactivation.nonce,
                    action: trustieAppseroDeactivation.slug + '_submit-uninstall-reason',
                    reason_id: ( 0 === $radio.length ) ? 'none' : $radio.val(),
                    reason_info: ( 0 !== $input.length ) ? $input.val().trim() : ''
                },
                beforeSend: function() {
                    button.addClass( 'disabled' );
                    button.text( 'Processing...' );
                },
                complete: function() {
                    window.location.href = deactivateLink;
                }
            });
        });
    });
}(jQuery));
