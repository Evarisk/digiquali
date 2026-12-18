/* Copyright (C) 2021-2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    js/digiquali.js
 * \ingroup digiquali
 * \brief   Javascript library of module DigiQuali
 */

/**
 * @namespace DigiQuali_Init
 *
 * @author Evarisk <technique@evarisk.com>
 */

if ( ! window.digiquali ) {
	/**
	 * [digiquali description]
	 *
	 * @memberof DigiQuali_Init
	 *
	 * @type {Object}
	 */
	window.digiquali = {};

	/**
	 * [scriptsLoaded description]
	 *
	 * @memberof DigiQuali_Init
	 *
	 * @type {Boolean}
	 */
	window.digiquali.scriptsLoaded = false;
}

if ( ! window.digiquali.scriptsLoaded ) {
	/**
	 * [description]
	 *
	 * @memberof DigiQuali_Init
	 *
	 * @returns {void} [description]
	 */
	window.digiquali.init = function() {
		window.digiquali.load_list_script();
	};

	/**
	 * [description]
	 *
	 * @memberof DigiQuali_Init
	 *
	 * @returns {void} [description]
	 */
	window.digiquali.load_list_script = function() {
		if ( ! window.digiquali.scriptsLoaded) {
			var key = undefined, slug = undefined;
			for ( key in window.digiquali ) {

				if ( window.digiquali[key].init ) {
					window.digiquali[key].init();
				}

				for ( slug in window.digiquali[key] ) {

					if ( window.digiquali[key] && window.digiquali[key][slug] && window.digiquali[key][slug].init ) {
						window.digiquali[key][slug].init();
					}

				}
			}

			window.digiquali.scriptsLoaded = true;
		}
	};

	/**
	 * [description]
	 *
	 * @memberof DigiQuali_Init
	 *
	 * @returns {void} [description]
	 */
	window.digiquali.refresh = function() {
		var key = undefined;
		var slug = undefined;
		for ( key in window.digiquali ) {
			if ( window.digiquali[key].refresh ) {
				window.digiquali[key].refresh();
			}

			for ( slug in window.digiquali[key] ) {

				if ( window.digiquali[key] && window.digiquali[key][slug] && window.digiquali[key][slug].refresh ) {
					window.digiquali[key][slug].refresh();
				}
			}
		}
	};

	$( document ).ready( window.digiquali.init );
}

