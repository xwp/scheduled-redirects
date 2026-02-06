/**
 * Admin JavaScript for Scheduled Redirects
 * 
 * Pure vanilla JavaScript - no jQuery!
 *
 * @package Scheduled_Redirects
 */

(function() {
	'use strict';

	/**
	 * Initialize when DOM is ready
	 */
	document.addEventListener('DOMContentLoaded', function() {
		initFormValidation();
		initClearButtons();
		initStatusUpdates();
	});

	/**
	 * Initialize form validation
	 */
	function initFormValidation() {
		const form = document.querySelector('#scheduled-redirects-form');
		
		if (!form) {
			return;
		}

		form.addEventListener('submit', function(e) {
			// Validate date ranges
			const rows = document.querySelectorAll('.redirect-row');
			let hasError = false;
			const errors = [];

			rows.forEach(function(row) {
				const redirectId = row.dataset.redirectId;
				const startDateInput = row.querySelector('input[name^="scheduled_start_date"]');
				const startTimeInput = row.querySelector('input[name^="scheduled_start_time"]');
				const endDateInput = row.querySelector('input[name^="scheduled_end_date"]');
				const endTimeInput = row.querySelector('input[name^="scheduled_end_time"]');

				if (!startDateInput || !endDateInput) {
					return;
				}

				// Check if both dates are set
				if (startDateInput.value && endDateInput.value) {
					const start = getWordPressDate(startDateInput.value, startTimeInput.value || '00:00');
					const end = getWordPressDate(endDateInput.value, endTimeInput.value || '23:59');

					// Validate end is after start
					if (end <= start) {
						e.preventDefault();
						hasError = true;
						errors.push('End date must be after start date for redirect #' + redirectId);
						
						// Highlight the inputs
						startDateInput.style.borderColor = '#d63638';
						startTimeInput.style.borderColor = '#d63638';
						endDateInput.style.borderColor = '#d63638';
						endTimeInput.style.borderColor = '#d63638';
					} else {
						// Clear any previous error highlighting
						startDateInput.style.borderColor = '';
						startTimeInput.style.borderColor = '';
						endDateInput.style.borderColor = '';
						endTimeInput.style.borderColor = '';
					}
				}
			});

			// Display errors
			if (hasError) {
				alert('Validation errors:\n\n' + errors.join('\n'));
			}
		});
	}

	/**
	 * Initialize clear schedule buttons
	 */
	function initClearButtons() {
		const clearButtons = document.querySelectorAll('.clear-schedule');

		clearButtons.forEach(function(button) {
			button.addEventListener('click', function(e) {
				// Confirm before clearing
				if (!confirm('Are you sure you want to clear the schedule for this redirect?')) {
					e.preventDefault();
					return;
				}
				// Form will be submitted via the form attribute on the button
			});
		});
	}

	/**
	 * Initialize real-time status updates
	 */
	function initStatusUpdates() {
		const dateInputs = document.querySelectorAll('.scheduled-date-input');
		
		dateInputs.forEach(function(input) {
			input.addEventListener('change', function() {
				const row = this.closest('.redirect-row');
				if (row) {
					updateStatusIndicator(row);
					toggleClearButton(row);
				}
			});
		});
	}

	/**
	 * Update status indicator based on dates
	 * 
	 * @param {HTMLElement} row The redirect row element
	 */
	function updateStatusIndicator(row) {
		const startDateInput = row.querySelector('input[name^="scheduled_start_date"]');
		const startTimeInput = row.querySelector('input[name^="scheduled_start_time"]');
		const endDateInput = row.querySelector('input[name^="scheduled_end_date"]');
		const endTimeInput = row.querySelector('input[name^="scheduled_end_time"]');
		const statusBadge = row.querySelector('.status-badge');
		
		if (!statusBadge || !startDateInput || !endDateInput) {
			return;
		}

		// Get current time adjusted for WordPress timezone
		const now = getWordPressNow();
		const start = getWordPressDate(startDateInput.value, startTimeInput.value || '00:00');
		const end = getWordPressDate(endDateInput.value, endTimeInput.value || '23:59');

		// Determine new status
		let newStatus = '';
		let newLabel = '';
		let newClass = '';
		const i18n = (typeof scheduledRedirects !== 'undefined' && scheduledRedirects.i18n) ? scheduledRedirects.i18n : {};

		if (start && start > now) {
			newStatus = 'scheduled';
			newLabel = i18n.scheduled || 'Scheduled';
			newClass = 'status-scheduled';
		} else if (end && end > now && (!start || start <= now)) {
			newStatus = 'on-schedule';
			newLabel = i18n.onSchedule || 'On Schedule';
			newClass = 'status-on-schedule';
		} else if (end && end <= now) {
			newStatus = 'expired';
			newLabel = i18n.expired || 'Expired';
			newClass = 'status-expired';
		} else {
			// Keep current status (active/inactive)
			return;
		}

		// Update badge
		statusBadge.className = 'status-badge ' + newClass;
		statusBadge.dataset.status = newStatus;
		statusBadge.innerHTML = '<span class="status-dot"></span>' + newLabel;
	}

	/**
	 * Toggle clear button visibility
	 * 
	 * @param {HTMLElement} row The redirect row element
	 */
	function toggleClearButton(row) {
		const startDateInput = row.querySelector('input[name^="scheduled_start_date"]');
		const endDateInput = row.querySelector('input[name^="scheduled_end_date"]');
		const clearButton = row.querySelector('.clear-schedule');
		
		if (!clearButton) {
			return;
		}

		// Show button if either date is set
		if (startDateInput.value || endDateInput.value) {
			clearButton.style.display = '';
		} else {
			clearButton.style.display = 'none';
		}
	}

	/**
	 * Get WordPress timezone offset in minutes
	 * 
	 * @return {number} Timezone offset in minutes
	 */
	function getWordPressTimezoneOffset() {
		if (typeof scheduledRedirects !== 'undefined' && scheduledRedirects.gmtOffset !== undefined) {
			// Convert hours to minutes (note: getTimezoneOffset returns opposite sign)
			// WordPress GMT offset: +5 means UTC+5, but getTimezoneOffset returns -300 for UTC+5
			// So we need to negate it
			return -(scheduledRedirects.gmtOffset * 60);
		}
		// Fallback to browser timezone
		return new Date().getTimezoneOffset();
	}

	/**
	 * Get current time adjusted for WordPress timezone
	 * 
	 * @return {Date} Current date/time adjusted for WordPress timezone
	 */
	function getWordPressNow() {
		const now = new Date();
		const wpOffset = getWordPressTimezoneOffset();
		const browserOffset = now.getTimezoneOffset();
		const offsetDiff = wpOffset - browserOffset;
		
		// Adjust date by offset difference (in minutes)
		return new Date(now.getTime() + (offsetDiff * 60 * 1000));
	}

	/**
	 * Convert local date/time to WordPress timezone aware date
	 * 
	 * @param {string} dateString Date string (YYYY-MM-DD)
	 * @param {string} timeString Time string (HH:MM)
	 * @return {Date} Date object adjusted for WordPress timezone
	 */
	function getWordPressDate(dateString, timeString) {
		if (!dateString) {
			return null;
		}

		// Create date string in ISO format
		const dateTimeString = dateString + 'T' + (timeString || '00:00');
		
		// Create date object (will be in browser timezone)
		const localDate = new Date(dateTimeString);
		
		// Adjust for WordPress timezone offset
		const wpOffset = getWordPressTimezoneOffset();
		const browserOffset = localDate.getTimezoneOffset();
		const offsetDiff = wpOffset - browserOffset;
		
		// Adjust date by offset difference (in minutes)
		return new Date(localDate.getTime() + (offsetDiff * 60 * 1000));
	}

})();
