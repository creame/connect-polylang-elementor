/**
 * CPEL Floating Switcher
 *
 * Main application component for managing the floating language switcher
 * settings in the admin dashboard.
 *
 * @package    Connect_Polylang_Elementor
 * @subpackage Connect_Polylang_Elementor/admin/dashboard/includes/js
 * @since     2.5.5
 */

(function () {
	"use strict";

	// Import WordPress element and i18n utilities
	const { createElement, render, Component } = wp.element;
	const { __, sprintf } = wp.i18n;

	// Highest value (px) each number setting accepts.
	const MAX_PX = {
		borderWidth: 20,
		flagRadius: 50,
		borderRadius: 100,
		customWidth: 1000,
		customPadding: 100,
	};

	// Lowest value (px), for settings that cannot go down to 0.
	const MIN_PX = {
		customWidth: 50,
	};

	// The max attribute only limits the arrows, so typed values are limited here.
	const parsePx = (value, max) => Math.min(max, parseInt(value, 10) || 0);

	/**
	 * FloaterApp Component
	 *
	 * Main React component that handles the entire floating switcher configuration interface.
	 */
	class FloaterApp extends Component {
		constructor(props) {
			super(props);

			// Load data from global window object passed from PHP
			const data = window.cpelFloaterData || {};

			// Initialize component state
			this.state = {
				config: data.config || this.getDefaultConfig(),
				languages: data.languages || [],
				currentDevice: "desktop",
				activeSection: "presets",
				isSaving: false,
				hasChanges: false,
				originalConfig: JSON.stringify(data.config || this.getDefaultConfig()),
				showColorPicker: null,
				showPresetConfirm: null,
			};

			this.presets = this.getPresets();
		}

		getDefaultConfig() {
			return {
				enabled: false,
				type: "dropdown",
				bgColor: "#ffffff",
				bgHoverColor: "#0000000d",
				textColor: "#143852",
				textHoverColor: "#1d2327",
				borderColor: "#1438521a",
				borderWidth: 1,
				borderRadius: [8, 8, 0, 0],
				size: "normal",
				flagShape: "rect",
				flagRadius: 2,
				enableCustomCss: true,
				customCss: "",
				enableTransitions: true,
				layoutCustomizer: {
					desktop: {
						position: "bottom-right",
						width: "default",
						customWidth: 216,
						padding: "default",
						customPadding: 0,
						flagIconPosition: "before",
						languageNames: "full",
						openOn: "hover",
					},
					mobile: {
						position: "bottom-right",
						width: "default",
						customWidth: 216,
						padding: "default",
						customPadding: 0,
						flagIconPosition: "before",
						languageNames: "full",
						openOn: "click",
					},
				},
			};
		}

		/**
		 * Side by Side fits only a few languages; with more the switcher shows as a dropdown.
		 */
		isSideBySideAllowed() {
			const data = window.cpelFloaterData || {};
			const max = data.sideBySideMaxLanguages || 3;
			return this.state.languages.length <= max;
		}

		/**
		 * Side by Side is always selectable. When the site has more languages than it supports the
		 * button still works but carries a tooltip; only the front end falls back to the dropdown.
		 */
		renderSideBySideButton() {
			const { config } = this.state;
			const allowed = this.isSideBySideAllowed();
			const button = createElement(
				"button",
				{
					className: `cpel-lc-mode-button ${
						config.type === "side-by-side" ? "active" : ""
					}`,
					type: "button",
					"aria-describedby": allowed ? undefined : "cpel-side-by-side-tip",
					onClick: () => this.updateConfig({ type: "side-by-side" }),
				},
				createElement("span", null, __("Side by Side", "connect-polylang-elementor"))
			);
			if (allowed) {
				return button;
			}
			return createElement(
				"span",
				{ className: "cpel-info-tip" },
				button,
				createElement(
					"span",
					{
						id: "cpel-side-by-side-tip",
						role: "tooltip",
						className: "cpel-info-tip__text",
					},
					sprintf(
						/* translators: %d: maximum number of languages for the Side by Side type. */
						__(
							"Side by Side supports up to %d languages. With more, the switcher shows as a dropdown on your site.",
							"connect-polylang-elementor"
						),
						(window.cpelFloaterData || {}).sideBySideMaxLanguages || 3
					)
				)
			);
		}

		getPresets() {
			return [
				{
					name: __("Clean Light", "connect-polylang-elementor"),
					config: {
						bgColor: "#ffffff",
						bgHoverColor: "#0000000d",
						textColor: "#143852",
						textHoverColor: "#1d2327",
						borderColor: "#1438521a",
					},
					background: "rgb(219, 219, 219)",
				},
				{
					name: __("Midnight Dark", "connect-polylang-elementor"),
					config: {
						bgColor: "#000000",
						bgHoverColor: "#444444",
						textColor: "#ffffff",
						textHoverColor: "#eeeeee",
						borderColor: "transparent",
					},
					background: "rgb(219, 219, 219)",
				},
				{
					name: __("Crisp Border", "connect-polylang-elementor"),
					config: {
						bgColor: "#FFFFFF",
						bgHoverColor: "#000000",
						textColor: "#143852",
						textHoverColor: "#ffffff",
						borderColor: "#143852",
					},
					background: "rgb(219, 219, 219)",
				},
				{
					name: __("Soft Tinted", "connect-polylang-elementor"),
					config: {
						bgColor: "#FFFFFFB2",
						bgHoverColor: "#0000000D",
						textColor: "#000000",
						textHoverColor: "#000000",
						borderColor: "transparent",
					},
					background:
						"linear-gradient(145.41deg, rgb(34, 113, 177) 20.41%, rgb(211, 180, 218) 96.59%)",
				},
			];
		}

		updateConfig(updates) {
			this.setState((prevState) => {
				const newConfig = { ...prevState.config, ...updates };
				return {
					config: newConfig,
					hasChanges: JSON.stringify(newConfig) !== prevState.originalConfig,
				};
			});
		}

		updateLayoutConfig(device, updates) {
			this.setState((prevState) => {
				const newConfig = {
					...prevState.config,
					layoutCustomizer: {
						...prevState.config.layoutCustomizer,
						[device]: {
							...prevState.config.layoutCustomizer[device],
							...updates,
						},
					},
				};
				return {
					config: newConfig,
					hasChanges: JSON.stringify(newConfig) !== prevState.originalConfig,
				};
			});
		}

		showPresetConfirmation(preset) {
			this.setState({ showPresetConfirm: preset });
		}

		applyPreset(preset) {
			this.updateConfig(preset.config);
			this.setState({ showPresetConfirm: null });
		}

		cancelPresetConfirmation() {
			this.setState({ showPresetConfirm: null });
		}

		isPresetActive(preset) {
			const { config } = this.state;
			const presetConfig = preset.config;
			return Object.keys(presetConfig).every((key) => {
				return config[key] === presetConfig[key];
			});
		}

		revertChanges() {
			const original = JSON.parse(this.state.originalConfig);
			this.setState({
				config: original,
				hasChanges: false,
			});
		}

		async saveSettings(overrideConfig) {
			// overrideConfig lets Reset persist the defaults without waiting for a state update.
			const config = overrideConfig || this.state.config;
			this.setState({ isSaving: true });

			const data = new FormData();
			data.append("action", "cpel_save_floating_switcher");
			data.append("nonce", window.cpelFloaterData.nonce);
			data.append("config", JSON.stringify(config));

			try {
				const response = await fetch(window.cpelFloaterData.ajaxUrl, {
					method: "POST",
					body: data,
					credentials: "same-origin",
				});

				const result = await response.json();

				if (result.success) {
					this.setState({
						config: config,
						originalConfig: JSON.stringify(config),
						hasChanges: false,
						isSaving: false,
					});
					// Keep the "Active" badge on the tab in step with the saved setting.
					document.querySelectorAll("[data-cpel-floater-badge]").forEach((badge) => {
						badge.hidden = !config.enabled;
					});
					this.showNotice(
						"success",
						__("Settings saved successfully!", "connect-polylang-elementor")
					);
				} else {
					throw new Error(
						result.data || __("Failed to save settings", "connect-polylang-elementor")
					);
				}
			} catch (error) {
				this.showNotice(
					"error",
					error.message || __("Failed to save settings", "connect-polylang-elementor")
				);
				this.setState({ isSaving: false });
			}
		}

		resetToDefault() {
			// Reset to factory defaults, discarding both saved and unsaved values, then persist.
			const confirmed = window.confirm(
				__(
					"Reset all floating switcher settings to their defaults? This discards any unsaved changes and cannot be undone.",
					"connect-polylang-elementor"
				)
			);
			if (!confirmed) {
				return;
			}
			this.saveSettings(this.getDefaultConfig());
		}

		showNotice(type, message) {
			const notice = document.createElement("div");
			notice.className = `notice notice-${type} is-dismissible cpel-inline-notice`;
			const noticeText = document.createElement("p");
			noticeText.textContent = message;
			notice.appendChild(noticeText);

			// Show the notice below the tabs, not above the header.
			const tabs = document.querySelector(".cpel-dashboard-wrap .nav-tab-wrapper");
			const header = document.querySelector(".cpel-dashboard-header");
			const wrap = document.querySelector(".wrap");
			if (tabs && tabs.parentNode) {
				tabs.parentNode.insertBefore(notice, tabs.nextSibling);
				setTimeout(() => notice.remove(), 3000);
			} else if (header && header.parentNode) {
				header.parentNode.insertBefore(notice, header.nextSibling);
				setTimeout(() => notice.remove(), 3000);
			} else if (wrap) {
				wrap.insertBefore(notice, wrap.firstChild);
				setTimeout(() => notice.remove(), 3000);
			}
		}

		toggleCollapsible(event) {
			const box = event.currentTarget.closest(".cpel-settings-box");
			if (box && box.classList.contains("cpel-collapsible")) {
				box.classList.toggle("open");
			}
		}

		render() {
			return createElement(
				"div",
				{ className: "cpel-floater-app-container" },
				createElement(
					"main",
					{ className: "cpel-ls-view" },
					this.renderEnableAndType(),
					createElement(
						"div",
						{ className: "cpel-floater-settings__wrapper" },
						this.renderLeftColumn(),
						this.renderRightColumn()
					)
				)
			);
		}

		renderRightColumn() {
			return createElement(
				"div",
				{ className: "cpel-floater-settings__left" },
				createElement(
					"div",
					{ className: "cpel-sticky-box" },
					this.renderActionButtons(),
					createElement("div", { className: "cpel-preview-card" }, this.renderPreviewBox()),
					this.renderAutoPolyPromo()
				)
			);
		}

		renderPreviewBox() {
			const { config, currentDevice, hasChanges } = this.state;

			return createElement(
				"div",
				{ className: "cpel-settings-box" },
				createElement(
					"header",
					{ className: "cpel-header" },
					createElement(
						"div",
						{ className: "cpel-preview-heading" },
						createElement(
							"span",
							{ className: "cpel-title" },
							__("Live Preview", "connect-polylang-elementor")
						),
						createElement(
							"p",
							{ className: "cpel-panel-description" },
							__("Hover or click the switcher to test", "connect-polylang-elementor")
						)
					),
					createElement(
						"div",
						{
							className: "cpel-preview-devices cpel-lc-mode-toggle",
							"aria-label": __("Preview device", "connect-polylang-elementor"),
						},
						["desktop", "mobile"].map((device) =>
							createElement(
								"button",
								{
									key: device,
									type: "button",
									className: `cpel-lc-mode-button ${currentDevice === device ? "active" : ""}`,
									"aria-label":
										device === "desktop"
											? __("Desktop preview", "connect-polylang-elementor")
											: __("Mobile preview", "connect-polylang-elementor"),
									"aria-pressed": currentDevice === device,
									onClick: () => this.setState({ currentDevice: device }),
								},
								device === "desktop"
									? this.renderDesktopIcon()
									: this.renderMobileIcon()
							)
						)
					)
				),
				createElement(
					"section",
					{ className: "cpel-body" },

					!config.enabled
						? createElement(
								"div",
								{
									className: "cpel-preview-disabled-message",
									style: {
										textAlign: "center",
										padding: "60px 20px",
										color: "#646970",
									},
								},
								createElement(
									"svg",
									{
										width: "48",
										height: "48",
										viewBox: "0 0 24 24",
										fill: "none",
										style: {
											margin: "0 auto 16px",
											display: "block",
											opacity: "0.5",
										},
									},
									createElement("path", {
										d: "M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z",
										fill: "#646970",
									})
								),
								createElement(
									"p",
									{
										style: {
											margin: "0 0 8px",
											fontSize: "14px",
											fontWeight: "500",
										},
									},
									__("Switcher is Disabled", "connect-polylang-elementor")
								),
								createElement(
									"p",
									{ style: { margin: "0", fontSize: "13px", opacity: "0.8" } },
									__(
										"Enable the floating switcher to see the preview",
										"connect-polylang-elementor"
									)
								)
							)
						: [
								config.enableCustomCss &&
									config.customCss &&
									createElement("style", null, config.customCss),

								createElement(
									"div",
									{
										className: `cpel-language-switcher-preview__container cpel-preview-${currentDevice}`,
										style: {
											"--cpel-preview-bg": `url(${window.cpelFloaterData.pluginUrl}assets/images/preview-bg.png)`,
										},
									},
									createElement(
										"div",
										{ className: "cpel-language-switcher-preview-box" },
										this.renderSwitcherPreview()
									)
								),
							]
				)
			);
		}

		renderAutoPolyPromo() {
			const autoPolyStatus = window.cpelFloaterData?.autoPolyStatus || {
				installed: false,
				active: false,
			};
			const isInstalled = autoPolyStatus.installed;
			const isActive = autoPolyStatus.active;
			const context = "floating_switcher";

			const buttonText = isActive
				? __("Go to Settings", "connect-polylang-elementor")
				: isInstalled
					? __("Activate", "connect-polylang-elementor")
					: __("Install AutoPoly", "connect-polylang-elementor");

			const actionUrl = isActive
				? autoPolyStatus.settings_url || "admin.php?page=polylang-atfp-dashboard"
				: "plugin-install.php?s=autopoly&tab=search&type=term";

			const pluginUrl = window.cpelFloaterData?.pluginUrl
				? `${window.cpelFloaterData.pluginUrl}admin/dashboard/assets/images/autopoly-ai-translation-for-polylang-pro.png`
				: "";

			return createElement(
				"div",
				{ className: "cpel-promo-box cpel-promo-box-floating-switcher" },
				createElement(
					"div",
					{ className: "cpel-promo-main" },
					createElement(
						"div",
						{ className: "cpel-promo-image-section" },
						createElement("img", {
							className: "cpel-promo-image",
							src: pluginUrl,
							alt: __("AutoPoly logo", "connect-polylang-elementor"),
						})
					),
					createElement(
						"div",
						{ className: "cpel-promo-text-section" },
						createElement(
							"div",
							{ className: "cpel-promo-header-row" },
							createElement(
								"strong",
								{ className: "cpel-promo-title" },
								autoPolyStatus.is_pro
									? __(
											"AutoPoly - AI Translation For Polylang (Pro)",
											"connect-polylang-elementor"
										)
									: __(
											"AutoPoly - AI Translation For Polylang",
											"connect-polylang-elementor"
										)
							)
						),
						createElement(
							"p",
							{ className: "cpel-promo-subtitle" },
							__(
								"Translate your Polylang website with AI, along with bulk translation, glossary, re-translation, and more.",
								"connect-polylang-elementor"
							)
						)
					)
				),
				createElement(
					"div",
					{ className: "cpel-promo-actions" },
					!isActive
						? createElement(
								"button",
								{
									className:
										"button button-primary cpel-promo-button cpel-autopoly-action-btn",
									type: "button",
									"data-context": context,
									"data-nonce": window.cpelFloaterData?.installNonce || "",
									onClick: this.handleInstallAutoPoly.bind(this),
								},
								buttonText
							)
						: createElement(
								"a",
								{
									href: actionUrl,
									className: "button button-primary cpel-promo-button",
									target: "_blank",
									rel: "noopener noreferrer",
								},
								buttonText
							),
					window.cpelFloaterData?.autoPolyProUrl &&
						createElement(
							"a",
							{
								href: window.cpelFloaterData.autoPolyProUrl,
								className: "button cpel-promo-button cpel-promo-button-pro",
								target: "_blank",
								rel: "noopener noreferrer",
							},
							__("Get Pro", "connect-polylang-elementor")
						)
				)
			);
		}

		handleInstallAutoPoly(event) {
			event.preventDefault();

			const button = event.target;
			const originalText = button.textContent;
			const context = "floating_switcher";

			const processingText = window.AutoPolyConfig
				? window.AutoPolyConfig.getProcessingText(originalText)
				: originalText.toLowerCase().indexOf("activate") !== -1
					? __("Activating...", "connect-polylang-elementor")
					: __("Installing...", "connect-polylang-elementor");

			button.textContent = processingText;
			button.disabled = true;
			button.style.opacity = "0.6";
			button.style.cursor = "not-allowed";

			const restoreButton = () => {
				button.textContent = originalText;
				button.disabled = false;
				button.style.opacity = "1";
				button.style.cursor = "pointer";
			};

			const formData = new FormData();
			formData.append("action", "cpel_install_autopoly");
			formData.append("nonce", window.cpelFloaterData.installNonce);

			fetch(window.cpelFloaterData.ajaxUrl, {
				method: "POST",
				body: formData,
			})
				.then((response) => response.json())
				.then((data) => {
					if (data.success) {
						const settingsLink = document.createElement("a");
						settingsLink.href =
							data.data.settingsUrl || "admin.php?page=polylang-atfp-dashboard";
						settingsLink.className =
							"button button-primary cpel-promo-button cpel-promo-button-upgrade";
						settingsLink.target = "_self";
						settingsLink.rel = "noopener noreferrer";
						settingsLink.textContent = __(
							"Go to Settings",
							"connect-polylang-elementor"
						);
						button.parentNode.replaceChild(settingsLink, button);

						this.showInstallMessage(
							"success",
							data.data.message ||
								__(
									"Plugin installed and activated successfully!",
									"connect-polylang-elementor"
								)
						);
					} else {
						restoreButton();
						this.showInstallMessage(
							"error",
							data.data.message ||
								__(
									"Failed to install plugin. Please try again.",
									"connect-polylang-elementor"
								)
						);
					}
				})
				.catch((error) => {
					restoreButton();
					this.showInstallMessage(
						"error",
						__(
							"Network error. Please check your connection and try again.",
							"connect-polylang-elementor"
						)
					);
				});
		}

		showInstallMessage(type, message) {
			const promoBox = document.querySelector(".cpel-promo-box");
			if (!promoBox) return;

			const existingMessage = promoBox.querySelector(".cpel-install-message");
			if (existingMessage) {
				existingMessage.remove();
			}

			const messageDiv = document.createElement("div");
			messageDiv.className = `cpel-install-message cpel-install-message--${type}`;
			messageDiv.textContent = message;

			promoBox.appendChild(messageDiv);
		}

		renderSwitcherPreview() {
			const { config, languages, currentDevice } = this.state;
			const layoutConfig = config.layoutCustomizer[currentDevice];

			const styles = this.buildPreviewStyles();

			const positionClass = layoutConfig.position.includes("bottom")
				? "cpel-switcher-position-bottom"
				: "cpel-switcher-position-top";

			// The preview reflects the chosen type so users can design Side by Side even when the
			// site has more languages than it supports; only the front end falls back to dropdown.
			const isDropdown = config.type === "dropdown";
			const isSideBySide = config.type === "side-by-side";

			let allLangs =
				languages.length > 0
					? languages
					: [
							{ code: "en", name: "English", flag: "" },
							{ code: "fr", name: "French", flag: "" },
						];

			const maxLanguages = isSideBySide ? 3 : 5;
			const sampleLangs = allLangs.slice(0, maxLanguages);

			const current = sampleLangs[0];
			const others = sampleLangs.slice(1);

			return createElement(
				"div",
				{
					className: `cpel-language-switcher cpel-floating-switcher cpel-ls-${
						isDropdown ? "dropdown" : "inline"
					} ${positionClass}`,
					style: styles,
				},
				createElement(
					"div",
					{ className: "cpel-language-switcher-inner" },
					isSideBySide
						? sampleLangs.map((lang, index) =>
								this.renderLanguageItem(lang, index === 0, layoutConfig, isDropdown)
							)
						: [
								this.renderLanguageItem(current, true, layoutConfig, isDropdown),
								others.length > 0 &&
									createElement(
										"div",
										{
											className:
												"cpel-switcher-dropdown-list cpel-preview-expanded",
										},
										others.map((lang) =>
											this.renderLanguageItem(
												lang,
												false,
												layoutConfig,
												isDropdown
											)
										)
									),
							]
				)
			);
		}

		renderLanguageItem(lang, isDefault, layoutConfig, isDropdown) {
			const flagUrl = lang.flag || `${window.cpelFloaterData.flagsPath}${lang.code}.png`;
			let displayName = "";
			if (layoutConfig.languageNames === "full") {
				displayName = lang.name;
			} else if (layoutConfig.languageNames === "short") {
				displayName = lang.code.toUpperCase();
			}
			return createElement(
				"a",
				{
					className: `cpel-language-item ${
						isDefault ? "cpel-language-item__default" : ""
					}`,
					onClick: (event) => event.preventDefault(),
				},
				layoutConfig.flagIconPosition === "before" &&
					createElement("img", {
						src: flagUrl,
						className: "cpel-flag-image",
						loading: "lazy",
						alt: lang.name,
					}),
				layoutConfig.languageNames !== "none" &&
					createElement(
						"span",
						{
							className: "cpel-language-item-name",
						},
						displayName
					),
				layoutConfig.flagIconPosition === "after" &&
					createElement("img", {
						src: flagUrl,
						className: "cpel-flag-image",
						loading: "lazy",
						alt: lang.name,
					}),
				isDefault &&
					isDropdown &&
					createElement(
						"svg",
						{
							className: "cpel-dropdown-arrow",
							width: "12",
							height: "8",
							viewBox: "0 0 12 8",
							fill: "none",
							"aria-hidden": "true",
						},
						createElement("path", {
							d: "M1 6.5L6 1.5L11 6.5",
							stroke: "currentColor",
							"stroke-width": "2",
							"stroke-linecap": "round",
							"stroke-linejoin": "round",
						})
					)
			);
		}

		buildPreviewStyles() {
			const { config, currentDevice } = this.state;
			const layoutConfig = config.layoutCustomizer[currentDevice];

			const position = layoutConfig.position || "bottom-right";
			const [vertical, horizontal] = position.split("-");

			return {
				"--bg": config.bgColor,
				"--bg-hover": config.bgHoverColor,
				"--text": config.textColor,
				"--text-hover": config.textHoverColor,
				"--border-color": config.borderColor,
				"--border-radius": config.borderRadius.map((radius) => radius + "px").join(" "),
				"--font-size": config.size === "large" ? "16px" : "14px",
				"--flag-size": config.size === "large" ? "20px" : "18px",
				"--flag-radius": config.flagRadius + "px",
				"--aspect-ratio": config.flagShape === "rect" ? "4/3" : "1",
				"--transition-duration": config.enableTransitions ? "0.2s" : "0s",
				"--switcher-width":
					layoutConfig.width === "custom" ? layoutConfig.customWidth + "px" : "auto",
				"--switcher-padding":
					layoutConfig.padding === "custom"
						? layoutConfig.customPadding + "px"
						: "0px 0px",
				"--border-width": config.borderWidth + "px",
				"--bottom": vertical === "bottom" ? "0px" : "auto",
				"--top": vertical === "top" ? "0px" : "auto",
				"--right": horizontal === "right" ? "14px" : "auto",
				"--left": horizontal === "left" ? "14px" : "auto",
			};
		}

		renderActionButtons() {
			const { hasChanges, isSaving } = this.state;

			return createElement(
				"div",
				{ className: "cpel-settings-actions" },
				createElement(
					"button",
					{
						className: "cpel-submit-btn",
						onClick: () => this.saveSettings(),
						disabled: !hasChanges || isSaving,
					},
					createElement(
						"span",
						null,
						isSaving
							? __("Saving...", "connect-polylang-elementor")
							: __("Save changes", "connect-polylang-elementor")
					)
				),
				createElement(
					"button",
					{
						className: "cpel-button-secondary",
						onClick: () => this.revertChanges(),
						disabled: !hasChanges,
						title: __("Revert to last saved values", "connect-polylang-elementor"),
					},
					createElement(
						"svg",
						{
							width: 14,
							height: 14,
							viewBox: "0 0 14 14",
							fill: "none",
							style: { marginRight: "6px", verticalAlign: "middle" },
						},
						createElement("path", {
							d: "M7.1752 0.713867C10.7452 0.713867 13.3002 3.54187 13.3002 7.01387C13.3002 10.4859 10.7452 13.3139 7.1752 13.3139C4.9352 13.3139 2.9612 12.2009 1.7992 10.5209L3.6122 9.45687C4.3822 10.5069 5.6142 11.2139 7.0002 11.2139C9.3102 11.2139 11.2002 9.26087 11.2002 7.01387C11.2002 4.76687 9.3102 2.81387 7.0002 2.81387C5.6212 2.81387 4.3962 3.51387 3.6262 4.55687L4.9002 5.61387L0.700195 7.01387V2.11387L2.0232 3.21987C3.2062 1.70087 5.0752 0.713867 7.1752 0.713867Z",
							fill: "#2271B1",
						})
					),
					__("Revert changes", "connect-polylang-elementor")
				),
				createElement(
					"button",
					{
						className: "cpel-button-secondary cpel-button-reset",
						onClick: () => this.resetToDefault(),
						disabled: isSaving,
						title: __(
							"Reset all settings to default",
							"connect-polylang-elementor"
						),
					},
					__("Reset to default", "connect-polylang-elementor")
				)
			);
		}

		renderLeftColumn() {
			return createElement(
				"div",
				{ className: "cpel-floater-settings__right" },
				createElement(
					"div",
					{
						className: "cpel-section-tabs",
						role: "tablist",
						"aria-label": __("Switcher settings", "connect-polylang-elementor"),
					},
					[
						[
							"presets",
							__("Presets", "connect-polylang-elementor"),
							"dashicons-images-alt2",
						],
						[
							"layout",
							__("Layout", "connect-polylang-elementor"),
							"dashicons-screenoptions",
						],
						[
							"appearance",
							__("Appearance & CSS", "connect-polylang-elementor"),
							"dashicons-art",
						],
					].map(([id, label, icon]) =>
						createElement(
							"button",
							{
								key: id,
								type: "button",
								role: "tab",
								id: `cpel-tab-${id}`,
								"aria-selected": this.state.activeSection === id,
								"aria-controls": `cpel-panel-${id}`,
								tabIndex: this.state.activeSection === id ? 0 : -1,
								className: this.state.activeSection === id ? "active" : "",
								onClick: () => this.setState({ activeSection: id }),
								onKeyDown: (event) => {
									const ids = ["presets", "layout", "appearance"];
									let next = ids.indexOf(id);
									if (event.key === "ArrowRight") next = (next + 1) % ids.length;
									else if (event.key === "ArrowLeft")
										next = (next + ids.length - 1) % ids.length;
									else if (event.key === "Home") next = 0;
									else if (event.key === "End") next = ids.length - 1;
									else return;
									event.preventDefault();
									this.setState({ activeSection: ids[next] }, () =>
										document.getElementById(`cpel-tab-${ids[next]}`).focus()
									);
								},
							},
							createElement("span", {
								className: `dashicons ${icon}`,
								"aria-hidden": true,
							}),
							label
						)
					)
				),
				[
					["presets", () => this.renderPresets()],
					["layout", () => this.renderCustomizeLayout()],
					["appearance", () => this.renderCustomizeDesign()],
				].map(([id, content]) =>
					createElement(
						"div",
						{
							key: id,
							id: `cpel-panel-${id}`,
							role: "tabpanel",
							"aria-labelledby": `cpel-tab-${id}`,
							hidden: this.state.activeSection !== id,
							tabIndex: 0,
						},
						content()
					)
				)
			);
		}

		renderEnableAndType() {
			const { config } = this.state;

			return createElement(
				"div",
				{ className: "cpel-settings-box cpel-enable-bar" },
				createElement(
					"header",
					{ className: "cpel-header" },
					createElement(
						"span",
						{ className: "cpel-title" },
						__("Floating Language Switcher Settings", "connect-polylang-elementor")
					)
				),
				createElement(
					"section",
					{ className: "cpel-body" },

					createElement(
						"div",
						{
							className: "cpel-field cpel-field--row",
							style: { marginBottom: "20px" },
						},
						createElement(
							"span",
							{ className: "cpel-field__label cpel-primary-text-bold" },
							__("Enable Floating Language Switcher", "connect-polylang-elementor"),
							createElement(
								"small",
								null,
								__(
									"Show a floating language selector across all frontend pages.",
									"connect-polylang-elementor"
								)
							)
						),
						this.renderToggleField(
							"enabled",
							config.enabled,
							config.enabled
								? __("Switcher is enabled", "connect-polylang-elementor")
								: __("Switcher is disabled", "connect-polylang-elementor"),
							null
						)
					),

					createElement("div", { className: "cpel-separator" }),

					createElement(
						"div",
						{
							className: "cpel-field cpel-field--row",
							style: { gap: "12px" },
						},
						createElement(
							"span",
							{ className: "cpel-field__label cpel-primary-text-bold" },
							__("Switcher Type", "connect-polylang-elementor")
						),
						createElement(
							"div",
							{ className: "cpel-lc-mode-toggle" },
							createElement(
								"button",
								{
									className: `cpel-lc-mode-button ${
										config.type === "dropdown" ? "active" : ""
									}`,
									type: "button",
									onClick: () => this.updateConfig({ type: "dropdown" }),
								},
								createElement(
									"span",
									null,
									__("Dropdown", "connect-polylang-elementor")
								)
							),
							this.renderSideBySideButton()
						)
					)
				)
			);
		}

		renderPresets() {
			// Preset thumbnails are a style sample capped at this many languages (see
			// renderPresetCard). Tell the user when the site has more than the preview shows.
			const previewMax = 3;
			const totalLangs = this.state.languages.length;
			const previewNote =
				totalLangs > previewMax
					? createElement(
							"p",
							{ className: "cpel-panel-description cpel-preset-preview-note" },
							sprintf(
								/* translators: 1: languages shown in the preview, 2: total site languages. */
								__(
									"Previews show the first %1$d of your %2$d languages.",
									"connect-polylang-elementor"
								),
								previewMax,
								totalLangs
							)
						)
					: null;
			return createElement(
				"div",
				{ className: "cpel-settings-box" },
				createElement(
					"header",
					{ className: "cpel-header" },
					createElement(
						"span",
						{ className: "cpel-title" },
						__("Choose a Starting Preset", "connect-polylang-elementor")
					),
					createElement(
						"p",
						{ className: "cpel-panel-description" },
						__(
							"Apply a ready-made style, then fine-tune layout or colors in the tabs above.",
							"connect-polylang-elementor"
						)
					),
					previewNote
				),
				createElement(
					"section",
					{ className: "cpel-body" },
					createElement(
						"div",
						{ className: "cpel-preset-applier" },
						this.presets.map((preset) => this.renderPresetCard(preset))
					)
				)
			);
		}

		renderPresetCard(preset) {
			const { languages, showPresetConfirm } = this.state;
			const { config } = this.state;
			// Reflect the chosen type; the dropdown fallback for too many languages is front-end only.
			const isDropdown = config.type === "dropdown";
			const isSideBySide = config.type === "side-by-side";

			let allLangs =
				languages.length > 0
					? languages
					: [
							{ code: "en", name: "English", flag: "" },
							{ code: "fr", name: "French", flag: "" },
						];

			// Preset thumbnails are a static style preview, so cap them at 3 languages.
			const maxLanguages = 3;
			const sampleLangs = allLangs.slice(0, maxLanguages);

			const presetStyles = {
				"--bg": preset.config.bgColor,
				"--bg-hover": preset.config.bgHoverColor,
				"--text": preset.config.textColor,
				"--text-hover": preset.config.textHoverColor,
				"--border-color": preset.config.borderColor,
				"--border-radius": "8px",
				"--font-size": "14px",
				"--flag-size": "18px",
				"--flag-radius": "2px",
				"--aspect-ratio": "4/3",
				"--transition-duration": "0.2s",
			};

			const current = sampleLangs[0];
			const others = sampleLangs.slice(1);

			const isConfirming = showPresetConfirm && showPresetConfirm.name === preset.name;

			return createElement(
				"div",
				{
					className: `cpel-preset-card${
						this.isPresetActive(preset) ? " cpel-preset-card-active" : ""
					}`,
					style: { ...presetStyles, position: "relative" },
				},

				isConfirming &&
					createElement(
						"div",
						{
							className: "cpel-preset-confirm-overlay",
						},
						createElement(
							"div",
							{ className: "cpel-preset-confirm-content" },
							createElement(
								"p",
								{ className: "cpel-preset-confirm-title" },
								__(
									"Are you sure you want to apply the ",
									"connect-polylang-elementor"
								),
								createElement("strong", null, preset.name),
								__(" preset?", "connect-polylang-elementor")
							),
							createElement(
								"p",
								{ className: "cpel-preset-confirm-warning" },
								__(
									"It will override your current settings.",
									"connect-polylang-elementor"
								)
							),
							createElement(
								"div",
								{ className: "cpel-preset-confirm-actions" },
								createElement(
									"button",
									{
										className:
											"cpel-preset-confirm-btn cpel-preset-confirm-btn-primary",
										onClick: () => this.applyPreset(preset),
									},
									__("Apply Preset", "connect-polylang-elementor")
								),
								createElement(
									"button",
									{
										className:
											"cpel-preset-confirm-btn cpel-preset-confirm-btn-secondary",
										onClick: () => this.cancelPresetConfirmation(),
									},
									__("Cancel", "connect-polylang-elementor")
								)
							)
						)
					),

				createElement(
					"div",
					{
						className: "cpel-preview-rect",
						style: { background: preset.background },
					},
					createElement(
						"div",
						{
							className: `cpel-preset-switcher-preview cpel-language-switcher cpel-floating-switcher cpel-ls-${
								isDropdown ? "dropdown" : "inline"
							} cpel-switcher-position-bottom`,
						},
						createElement(
							"div",
							{ className: "cpel-language-switcher-inner" },
							isSideBySide
								? sampleLangs.map((lang, index) =>
										createElement(
											"a",
											{
												className: `cpel-language-item ${
													index === 0 ? "cpel-language-item__current" : ""
												}`,
												onClick: (event) => event.preventDefault(),
											},
											createElement("img", {
												src:
													lang.flag ||
													`${window.cpelFloaterData.flagsPath}${lang.code}.png`,
												className: "cpel-flag-image",
												loading: "lazy",
												alt: lang.name,
											}),
											createElement(
												"span",
												{ className: "cpel-language-item-name" },
												lang.name
											)
										)
									)
								: [
										createElement(
											"a",
											{
												className:
													"cpel-language-item cpel-language-item__default",
												onClick: (event) => event.preventDefault(),
											},
											createElement("img", {
												src:
													current.flag ||
													`${window.cpelFloaterData.flagsPath}${current.code}.png`,
												className: "cpel-flag-image",
												loading: "lazy",
												alt: current.name,
											}),
											createElement(
												"span",
												{ className: "cpel-language-item-name" },
												current.name
											)
										),
										others.length > 0 &&
											createElement(
												"div",
												{ className: "cpel-switcher-dropdown-list" },
												others.map((lang) =>
													createElement(
														"a",
														{
															className: "cpel-language-item",
															onClick: (event) =>
																event.preventDefault(),
														},
														createElement("img", {
															src:
																lang.flag ||
																`${window.cpelFloaterData.flagsPath}${lang.code}.png`,
															className: "cpel-flag-image",
															loading: "lazy",
															alt: lang.name,
														}),
														createElement(
															"span",
															{
																className:
																	"cpel-language-item-name",
															},
															lang.name
														)
													)
												)
											),
									]
						)
					)
				),
				createElement(
					"div",
					{ className: "cpel-preset-footer" },
					createElement("strong", null, preset.name),
					createElement(
						"button",
						{
							className: `cpel-apply-btn${
								this.isPresetActive(preset) ? " cpel-apply-btn-active" : ""
							}`,
							onClick: () => this.showPresetConfirmation(preset),
							disabled: this.isPresetActive(preset),
						},
						this.isPresetActive(preset)
							? __("Applied", "connect-polylang-elementor")
							: __("Apply", "connect-polylang-elementor")
					)
				)
			);
		}

		renderCustomizeDesign() {
			const { config } = this.state;

			return createElement(
				"div",
				{
					className: "cpel-settings-box cpel-design-panel",
					style: { "--cpel-field-label-width": "190px" },
				},
				createElement(
					"header",
					{
						className: "cpel-header",
					},
					createElement(
						"span",
						{ className: "cpel-title" },
						__("Colors, Borders & Custom CSS", "connect-polylang-elementor")
					),
					createElement(
						"p",
						{ className: "cpel-panel-description" },
						__(
							"Fine-tune surface colors, corner rounding, flag proportions, and optional CSS overrides.",
							"connect-polylang-elementor"
						)
					)
				),
				createElement(
					"section",
					{ className: "cpel-body" },

					this.renderColorField(
						"bgColor",
						__("Background color", "connect-polylang-elementor"),
						config.bgColor
					),
					this.renderColorField(
						"bgHoverColor",
						__("Background hover color", "connect-polylang-elementor"),
						config.bgHoverColor
					),
					this.renderColorField(
						"textColor",
						__("Text color", "connect-polylang-elementor"),
						config.textColor
					),
					this.renderColorField(
						"textHoverColor",
						__("Text hover color", "connect-polylang-elementor"),
						config.textHoverColor
					),
					this.renderColorField(
						"borderColor",
						__("Switcher border color", "connect-polylang-elementor"),
						config.borderColor
					),

					createElement(
						"div",
						{ className: "cpel-border-controls" },
						this.renderNumberField(
							"borderWidth",
							__("Border width", "connect-polylang-elementor"),
							config.borderWidth
						),

						this.renderBorderRadiusField()
					),

					createElement("div", { className: "cpel-separator" }),

					this.renderToggleField(
						"enableTransitions",
						config.enableTransitions,
						__("Switcher animations", "connect-polylang-elementor"),
						null
					),

					createElement("div", { className: "cpel-separator" }),

					this.renderRadioGroup(
						"size",
						config.size,
						[
							{
								value: "normal",
								label: __("Normal", "connect-polylang-elementor"),
							},
							{
								value: "large",
								label: __("Large", "connect-polylang-elementor"),
							},
						],
						__("Flag and text size", "connect-polylang-elementor"),
						"column"
					),

					createElement("div", { className: "cpel-separator" }),

					this.renderRadioGroup(
						"flagShape",
						config.flagShape,
						[
							{
								value: "rect",
								label: __("Rectangle (4:3)", "connect-polylang-elementor"),
							},
							{
								value: "square",
								label: __("Square (1:1)", "connect-polylang-elementor"),
							},
						],
						__("Flag icons shape", "connect-polylang-elementor"),
						"column"
					),

					this.renderNumberField(
						"flagRadius",
						__("Flag icons border radius", "connect-polylang-elementor"),
						config.flagRadius
					),

					createElement("div", { className: "cpel-separator" }),

					// Users without the edit_css capability cannot change custom CSS (the server keeps the saved value).
					window.cpelFloaterData?.canEditCss === false
						? createElement(
								"p",
								{ className: "description cpel-field" },
								__(
									"Custom CSS can only be changed by users who are allowed to edit CSS.",
									"connect-polylang-elementor"
								)
							)
						: this.renderToggleField(
								"enableCustomCss",
								config.enableCustomCss,
								__("Enable custom CSS", "connect-polylang-elementor"),
								null
							),

					window.cpelFloaterData?.canEditCss !== false &&
						config.enableCustomCss &&
						this.renderCustomCssField()
				)
			);
		}

		renderCustomizeLayout() {
			const { config, currentDevice } = this.state;
			const layoutConfig = config.layoutCustomizer[currentDevice];

			return createElement(
				"div",
				{ className: "cpel-settings-box cpel-layout-panel" },
				createElement(
					"header",
					{
						className: "cpel-header",
					},
					createElement(
						"span",
						{ className: "cpel-title" },
						__("Position & Layout", "connect-polylang-elementor")
					),
					createElement(
						"p",
						{ className: "cpel-panel-description" },
						__(
							"Configure placement and label display independently for Desktop and Mobile.",
							"connect-polylang-elementor"
						)
					)
				),
				createElement(
					"section",
					{ className: "cpel-body" },
					createElement(
						"div",
						{
							className:
								"cpel-layout-customizer-field cpel-field cpel-field--column cpel-field cpel-field--row",
						},
						createElement(
							"div",
							{ className: "cpel-lc-mode-toggle" },
							createElement(
								"button",
								{
									className: `cpel-lc-mode-button ${
										currentDevice === "desktop" ? "active" : ""
									}`,
									type: "button",
									onClick: () => this.setState({ currentDevice: "desktop" }),
								},
								this.renderDesktopIcon(),
								createElement(
									"span",
									null,
									__("Desktop", "connect-polylang-elementor")
								)
							),
							createElement(
								"button",
								{
									className: `cpel-lc-mode-button ${
										currentDevice === "mobile" ? "active" : ""
									}`,
									type: "button",
									onClick: () => this.setState({ currentDevice: "mobile" }),
								},
								this.renderMobileIcon(),
								createElement(
									"span",
									null,
									__("Mobile", "connect-polylang-elementor")
								)
							)
						),

						createElement(
							"div",
							{ className: "cpel-lc-settings-panel" },
							createElement(
								"div",
								{ className: "cpel-lc-section" },
								createElement(
									"div",
									{ className: "cpel-lc-subfield" },
									this.renderLayoutRadioGroup(
										"position",
										[
											{
												value: "bottom-right",
												label: __(
													"Bottom Right",
													"connect-polylang-elementor"
												),
											},
											{
												value: "bottom-left",
												label: __(
													"Bottom Left",
													"connect-polylang-elementor"
												),
											},
											{
												value: "top-right",
												label: __(
													"Top Right",
													"connect-polylang-elementor"
												),
											},
											{
												value: "top-left",
												label: __("Top Left", "connect-polylang-elementor"),
											},
										],
										__("Switcher Position", "connect-polylang-elementor")
									)
								),

								createElement(
									"div",
									{ className: "cpel-lc-subfield" },
									this.renderLayoutRadioGroup(
										"width",
										[
											{
												value: "default",
												label: __("Default", "connect-polylang-elementor"),
											},
											{
												value: "custom",
												label: __("Custom", "connect-polylang-elementor"),
											},
										],
										__("Switcher Width", "connect-polylang-elementor")
									)
								),

								layoutConfig.width === "custom" &&
									createElement(
										"div",
										{ className: "cpel-lc-subfield" },
										this.renderLayoutNumberField(
											"customWidth",
											__("Custom Width", "connect-polylang-elementor"),
											layoutConfig.customWidth
										)
									),

								createElement(
									"div",
									{ className: "cpel-lc-subfield" },
									this.renderLayoutRadioGroup(
										"padding",
										[
											{
												value: "default",
												label: __("Default", "connect-polylang-elementor"),
											},
											{
												value: "custom",
												label: __("Custom", "connect-polylang-elementor"),
											},
										],
										__("Switcher Padding", "connect-polylang-elementor")
									)
								),

								layoutConfig.padding === "custom" &&
									createElement(
										"div",
										{ className: "cpel-lc-subfield" },
										this.renderLayoutNumberField(
											"customPadding",
											__("Custom Padding", "connect-polylang-elementor"),
											layoutConfig.customPadding
										)
									),

								createElement(
									"div",
									{ className: "cpel-lc-subfield" },
									this.renderLayoutRadioGroup(
										"flagIconPosition",
										[
											{
												value: "before",
												label: __(
													"Before Language",
													"connect-polylang-elementor"
												),
											},
											{
												value: "after",
												label: __(
													"After Language",
													"connect-polylang-elementor"
												),
											},
											{
												value: "hide",
												label: __(
													"Hide Icons",
													"connect-polylang-elementor"
												),
											},
										],
										__("Flag Icons Position", "connect-polylang-elementor")
									)
								),

								createElement(
									"div",
									{ className: "cpel-lc-subfield" },
									this.renderLayoutRadioGroup(
										"languageNames",
										[
											{
												value: "full",
												label: __(
													"Full Names",
													"connect-polylang-elementor"
												),
											},
											{
												value: "short",
												label: __(
													"Short Names",
													"connect-polylang-elementor"
												),
											},
											{
												value: "none",
												label: __("No Names", "connect-polylang-elementor"),
											},
										],
										__("Language Names", "connect-polylang-elementor")
									)
								),

								(config.type === "dropdown" || !this.isSideBySideAllowed()) &&
									createElement(
										"div",
										{ className: "cpel-lc-subfield" },
										this.renderLayoutRadioGroup(
											"openOn",
											[
												{
													value: "hover",
													label: __(
														"Hover",
														"connect-polylang-elementor"
													),
												},
												{
													value: "click",
													label: __(
														"Click",
														"connect-polylang-elementor"
													),
												},
											],
											__("Open Dropdown On", "connect-polylang-elementor")
										)
									)
							)
						)
					)
				)
			);
		}

		renderToggleField(key, value, label, description) {
			return createElement(
				"div",
				{ className: "cpel-toggle-status-field cpel-field cpel-field--row" },
				createElement("span", { className: "cpel-primary-text" }, label),
				createElement(
					"div",
					{ className: "cpel-toggle-wrapper" },
					createElement(
						"div",
						{ className: "cpel-toggle-inner" },
						createElement("input", {
							type: "checkbox",
							className: "cpel-toggle-input",
							"aria-label": label,
							checked: value,
							onChange: (event) => this.updateConfig({ [key]: event.target.checked }),
						}),
						createElement("span", { className: "cpel-toggle-slider" })
					)
				)
			);
		}

		renderRadioGroup(key, value, options, title = null, layout = "column") {
			return createElement(
				"div",
				{
					className: `cpel-radio-group__wrapper cpel-field cpel-field--${layout}`,
				},
				title &&
					createElement(
						"span",
						{ className: "cpel-field__label cpel-primary-text-bold" },
						title
					),
				createElement(
					"div",
					{ className: "cpel-radio-group" },
					options.map((option) =>
						createElement(
							"div",
							{ className: "cpel-radio-option", key: option.value },
							createElement(
								"label",
								{ className: "cpel-radio-label" },
								createElement("input", {
									type: "radio",
									name: key,
									checked: value === option.value,
									value: option.value,
									onChange: (event) =>
										this.updateConfig({ [key]: event.target.value }),
								}),
								createElement("span", null, option.label)
							)
						)
					)
				)
			);
		}

		renderLayoutRadioGroup(key, options, title) {
			const { currentDevice, config } = this.state;
			const value = config.layoutCustomizer[currentDevice][key];

			return createElement(
				"div",
				{ className: "cpel-radio-group__wrapper" },
				createElement(
					"span",
					{ className: "cpel-field__label cpel-primary-text-bold" },
					title
				),
				createElement(
					"div",
					{ className: "cpel-radio-group" },
					options.map((option) =>
						createElement(
							"div",
							{ className: "cpel-radio-option", key: option.value },
							createElement(
								"label",
								{ className: "cpel-radio-label" },
								createElement("input", {
									type: "radio",
									name: `${currentDevice}-${key}`,
									checked: value === option.value,
									value: option.value,
									onChange: (event) =>
										this.updateLayoutConfig(currentDevice, {
											[key]: event.target.value,
										}),
								}),
								createElement("span", null, option.label)
							)
						)
					)
				)
			);
		}

		renderColorField(key, label, value) {
			const displayValue = value && value.length > 7 ? value.substring(0, 7) : value;
			const isTransparent = value === "transparent";

			return createElement(
				"div",
				{ className: "cpel-field cpel-field--row cpel-color-field" },
				createElement(
					"span",
					{ className: "cpel-field__label cpel-primary-text-bold" },
					label
				),
				createElement(
					"div",
					{ className: "cpel-color__wrapper" },
					createElement("input", {
						type: "color",
						"aria-label": label,
						className: "cpel-color-input",
						value: isTransparent ? "#ffffff" : displayValue,
						onChange: (event) => this.updateConfig({ [key]: event.target.value }),
						title: __("Pick a color", "connect-polylang-elementor"),
					}),
					createElement(
						"span",
						{
							className: "cpel-color-code cpel-primary-text",
							style: { cursor: isTransparent ? "pointer" : "default" },
							onClick: isTransparent
								? () => this.updateConfig({ [key]: "#000000" })
								: null,
						},
						value.toUpperCase()
					)
				)
			);
		}

		/**
		 * Number box with its px unit. The minimum applies when the user leaves the box,
		 * so that a value like 200 can still be typed digit by digit.
		 */
		renderPxInput(key, label, value, onValueChange) {
			const min = MIN_PX[key] || 0;

			return createElement(
				"div",
				{ className: "cpel-number__wrapper" },
				createElement("input", {
					type: "number",
					"aria-label": label,
					className: "cpel-number-input",
					min: min,
					max: MAX_PX[key],
					value: value,
					onChange: (event) => onValueChange(parsePx(event.target.value, MAX_PX[key])),
					onBlur: () => {
						if (value < min) {
							onValueChange(min);
						}
					},
				}),
				createElement("span", { className: "cpel-number-unit" }, "px")
			);
		}

		renderNumberField(key, label, value) {
			return createElement(
				"div",
				{ className: "cpel-field cpel-field--row" },
				createElement(
					"span",
					{ className: "cpel-field__label cpel-primary-text-bold" },
					label
				),
				this.renderPxInput(key, label, value, (newValue) =>
					this.updateConfig({ [key]: newValue })
				)
			);
		}

		renderLayoutNumberField(key, label, value) {
			const { currentDevice } = this.state;

			return createElement(
				"div",
				{ className: "cpel-field cpel-field--row" },
				createElement(
					"span",
					{ className: "cpel-field__label cpel-primary-text-bold" },
					label
				),
				this.renderPxInput(key, label, value, (newValue) =>
					this.updateLayoutConfig(currentDevice, { [key]: newValue })
				)
			);
		}

		renderBorderRadiusField() {
			const { config } = this.state;

			const corners = [
				__("Top Left", "connect-polylang-elementor"),
				__("Top Right", "connect-polylang-elementor"),
				__("Bottom Right", "connect-polylang-elementor"),
				__("Bottom Left", "connect-polylang-elementor"),
			];

			return createElement(
				"div",
				{ className: "cpel-field cpel-field--column" },
				createElement(
					"span",
					{ className: "cpel-field__label cpel-primary-text-bold" },
					__("Border radius", "connect-polylang-elementor")
				),
				createElement(
					"div",
					{ className: "cpel-quad-grid" },
					corners.map((corner, index) =>
						createElement(
							"div",
							{ className: "cpel-quad-radius-corner", key: corner },
							createElement(
								"span",
								{ className: "cpel-primary-text cpel-corner-label" },
								corner
							),
							this.renderPxInput(
								"borderRadius",
								corner,
								config.borderRadius[index],
								(newValue) => {
									const newRadius = [...config.borderRadius];
									newRadius[index] = newValue;
									this.updateConfig({ borderRadius: newRadius });
								}
							)
						)
					)
				)
			);
		}

		renderCustomCssField() {
			const { config } = this.state;

			return createElement(
				"div",
				{
					className: "cpel-custom-css-editor cpel-field cpel-field--row",
					style: { display: config.enableCustomCss ? "block" : "none" },
				},
				createElement("textarea", {
					placeholder: __("Write custom CSS here...", "connect-polylang-elementor"),
					value: config.customCss,
					onChange: (event) => this.updateConfig({ customCss: event.target.value }),
					style: {
						width: "100%",
						minHeight: "200px",
						fontFamily: '"Courier New", monospace',
						fontSize: "13px",
					},
				})
			);
		}

		renderChevron() {
			return createElement(
				"svg",
				{
					className: "cpel-chevron open",
					viewBox: "0 0 20 20",
					width: 20,
					height: 20,
				},
				createElement("path", {
					d: "M5 6L10 11L15 6L17 7L10 14L3 7L5 6Z",
					fill: "#9CA1A8",
				})
			);
		}

		renderDesktopIcon() {
			return createElement(
				"svg",
				{
					width: 20,
					height: 20,
					viewBox: "0 0 20 20",
					fill: "none",
				},
				createElement("path", {
					fillRule: "evenodd",
					clipRule: "evenodd",
					d: "M3 2H17C17.55 2 18 2.45 18 3V13C18 13.55 17.55 14 17 14H12V16H14C14.55 16 15 16.45 15 17V18H5V17C5 16.45 5.45 16 6 16H8V14H3C2.45 14 2 13.55 2 13V3C2 2.45 2.45 2 3 2ZM16 11V4H4V11H16Z",
					fill: "#1D2327",
				})
			);
		}

		renderMobileIcon() {
			return createElement(
				"svg",
				{
					width: 20,
					height: 20,
					viewBox: "0 0 20 20",
					fill: "none",
				},
				createElement("path", {
					fillRule: "evenodd",
					clipRule: "evenodd",
					d: "M6 2H14C14.55 2 15 2.45 15 3V17C15 17.55 14.55 18 14 18H6C5.45 18 5 17.55 5 17V3C5 2.45 5.45 2 6 2ZM13 14V4H7V14H13Z",
					fill: "#1D2327",
				})
			);
		}
	}

	/**
	 * Initialize the App
	 */
	document.addEventListener("DOMContentLoaded", function () {
		const root = document.getElementById("cpel-floater-app-root");

		if (root && typeof wp !== "undefined" && wp.element) {
			render(createElement(FloaterApp), root);
		}
	});
})();
