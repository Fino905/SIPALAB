(() => {
	function setupPageLoader() {
		if (!window.location.pathname.includes("/pages/")) return;

		const loader = document.createElement("div");
		loader.className = "page-skeleton-loader";
		loader.setAttribute("aria-label", "Memuat halaman");
		loader.innerHTML = `
			<div class="skeleton-stats">
				<span></span><span></span><span></span>
			</div>
			<div class="skeleton-toolbar"></div>
			<div class="skeleton-table">
				<div class="skeleton-table-row skeleton-table-head"></div>
				<div class="skeleton-table-row"></div>
				<div class="skeleton-table-row"></div>
				<div class="skeleton-table-row"></div>
				<div class="skeleton-table-row"></div>
				<div class="skeleton-table-row"></div>
			</div>
		`;
		document.body.appendChild(loader);
		window.setTimeout(() => loader.classList.add("is-loaded"), 520);
		window.setTimeout(() => loader.remove(), 780);
	}

	function setupLoginTransition() {
		if (!document.body.classList.contains("login-page")) return;
		const form = document.querySelector(".login-form");
		if (!form) return;

		form.addEventListener("submit", (event) => {
			if (form.dataset.transitioning === "true") return;
			event.preventDefault();
			form.dataset.transitioning = "true";
			const script = document.querySelector('script[src*="assets/js/script.js"]');
			const logoUrl = new URL("assets/images/logo.png", script.src).href;
			const loader = document.createElement("div");
			loader.className = "auth-loader is-visible";
			loader.innerHTML = `
				<div class="auth-loader-icon"><img src="${logoUrl}" alt="SIPALAB"></div>
				<strong>Menyiapkan sesi SIPALAB</strong>
				<h2>Mengalihkan ke Dashboard...</h2>
				<p>Mohon tunggu sebentar, sedang menyiapkan data dashboard Anda.</p>
				<span class="auth-loader-status"><i></i> Memuat halaman...</span>
			`;
			document.body.appendChild(loader);
			window.setTimeout(() => form.submit(), 2600);
		});
	}

	function setupLogoutTransition() {
		if (document.body.classList.contains("login-page")) return;
		const script = document.currentScript || document.querySelector('script[src*="assets/js/script.js"]');
		if (!script) return;

		document.addEventListener("click", (event) => {
			const link = event.target.closest('a[href*="logout.php"]');
			if (!link || document.body.dataset.loggingOut === "true") return;

			event.preventDefault();
			document.body.dataset.loggingOut = "true";
			const logoUrl = new URL("../../assets/images/logo.png", script.src).href;
			const loader = document.createElement("div");
			loader.className = "auth-loader is-visible";
			loader.innerHTML = `
				<div class="auth-loader-icon"><img src="${logoUrl}" alt="SIPALAB"></div>
				<strong>Sesi selesai</strong>
				<h2>Keluar dari SIPALAB...</h2>
				<p>Mohon tunggu sebentar, sesi Anda sedang diakhiri.</p>
				<span class="auth-loader-status"><i></i> Mengakhiri sesi...</span>
			`;
			document.body.appendChild(loader);
			window.setTimeout(() => { window.location.href = link.href; }, 1800);
		});
	}

	function setupDeleteConfirm() {
		document.addEventListener("click", (event) => {
			const link = event.target.closest('a[href*="hapus.php"]');
			if (!link || document.querySelector(".delete-dialog")) return;
			event.preventDefault();

			const dialog = document.createElement("div");
			dialog.className = "delete-dialog";
			dialog.setAttribute("role", "dialog");
			dialog.setAttribute("aria-modal", "true");
			dialog.innerHTML = `
				<div class="delete-dialog-card">
					<span class="delete-dialog-icon">!</span>
					<h2>Konfirmasi Hapus</h2>
					<p>Data yang dihapus tidak dapat dikembalikan. Lanjutkan?</p>
					<div class="delete-dialog-actions">
						<button class="delete-dialog-cancel" type="button">Tidak</button>
						<button class="delete-dialog-confirm" type="button">Ya, Hapus</button>
					</div>
				</div>
			`;
			document.body.appendChild(dialog);

			const close = () => {
				dialog.classList.add("is-closing");
				window.setTimeout(() => dialog.remove(), 180);
			};
			dialog.querySelector(".delete-dialog-cancel").addEventListener("click", close);
			dialog.querySelector(".delete-dialog-confirm").addEventListener("click", () => {
				window.location.href = link.href;
			});
			dialog.addEventListener("click", (dialogEvent) => {
				if (dialogEvent.target === dialog) close();
			});
		});
	}

	function addSharedSideMenu() {
		if (document.querySelector(".app-shell, .page-sidebar") || document.body.classList.contains("login-page")) return;

		const script = document.currentScript;
		const appRoot = new URL("../../", script.src).href;
		const links = [
			["dashboard.php", "▦", "Dashboard", ""],
			["pages/kategori/index.php", "◈", "Kategori alat", "DATA UTAMA"],
			["pages/alat/index.php", "▣", "Data alat", ""],
			["pages/peminjam/index.php", "♙", "Peminjam", ""],
			["pages/peminjaman/index.php", "↗", "Peminjaman", "TRANSAKSI"],
			["pages/pengembalian/index.php", "↙", "Pengembalian", ""]
		];
		const isPetugas = document.body.dataset.role === "petugas";
		const visibleLinks = isPetugas ? links.filter(([path]) => path === "dashboard.php" || path.includes("peminjaman") || path.includes("pengembalian")) : links;

		const sidebar = document.createElement("aside");
		sidebar.className = "sidebar";
		sidebar.innerHTML = `
			<a class="brand-mark" href="${appRoot}dashboard.php"><span class="brand-dot"></span>SIPALAB</a>
			<p class="sidebar-caption">LABORATORY OPERATIONS</p>
			<nav class="sidebar-nav" aria-label="Navigasi dashboard"></nav>
			<div class="sidebar-bottom">
				<div class="user-mini">
					<span class="avatar">A</span>
					<span><strong>${isPetugas ? "Petugas SIPALAB" : "Administrator SIPALAB"}</strong><small>${isPetugas ? "Petugas" : "Admin"}</small></span>
				</div>
				<a class="logout-link" href="${appRoot}logout.php">↪ Keluar</a>
			</div>
		`;

		const nav = sidebar.querySelector(".sidebar-nav");
		const currentPath = window.location.pathname;
		visibleLinks.forEach(([path, icon, label, section]) => {
			if (section) {
				const heading = document.createElement("p");
				heading.className = "nav-section";
				heading.textContent = section;
				nav.appendChild(heading);
			}

			const link = document.createElement("a");
			link.className = "nav-item";
			link.href = new URL(path, appRoot).href;
			link.innerHTML = `<span class="nav-icon">${icon}</span>${label}`;
			if (currentPath.endsWith(path)) link.classList.add("active");
			nav.appendChild(link);
		});

		document.body.classList.add("has-side-menu");
		document.body.prepend(sidebar);
	}

	function setupSidebarDrawer() {
		if (document.body.classList.contains("login-page")) return;

		const sidebar = document.querySelector(".sidebar");
		if (!sidebar || document.querySelector(".sidebar-toggle")) return;

		const toggle = document.createElement("button");
		toggle.className = "sidebar-toggle";
		toggle.type = "button";
		toggle.setAttribute("aria-label", "Buka menu navigasi");
		toggle.innerHTML = "<span></span><span></span><span></span>";

		const backdrop = document.createElement("button");
		backdrop.className = "sidebar-backdrop";
		backdrop.type = "button";
		backdrop.setAttribute("aria-label", "Tutup menu navigasi");

		const closeMenu = () => {
			document.body.classList.remove("sidebar-open");
			sidebar.classList.remove("is-open");
		};

		toggle.addEventListener("click", () => {
			document.body.classList.add("sidebar-open");
			sidebar.classList.add("is-open");
		});
		backdrop.addEventListener("click", closeMenu);
		document.body.append(toggle, backdrop);
	}

	function setupFormModal() {
		if (document.body.classList.contains("login-page")) return;
		const form = document.querySelector("body > form:not(.page-toolbar)");
		if (!form || document.querySelector(".form-modal")) return;

		const heading = document.querySelector("body > h1, body > h2");
		const title = heading ? heading.textContent.trim() : "Form SIPALAB";
		const modal = document.createElement("section");
		modal.className = "form-modal";
		modal.setAttribute("role", "dialog");
		modal.setAttribute("aria-modal", "true");
		modal.innerHTML = `
			<header class="form-modal-header">
				<div><span class="form-modal-icon">✦</span><div><h2>${title}</h2><p>Lengkapi data berikut untuk melanjutkan.</p></div></div>
				<button class="form-modal-close" type="button" aria-label="Tutup form">×</button>
			</header>
			<div class="form-modal-body"></div>
		`;
		form.parentNode.insertBefore(modal, form);
		modal.querySelector(".form-modal-body").appendChild(form);
		document.body.classList.add("form-page");

		const closeModal = () => {
			modal.classList.add("is-closing");
			const fallback = form.querySelector('a[href="index.php"]');
			window.setTimeout(() => {
				if (fallback) window.location.href = fallback.href;
				else window.history.back();
			}, 260);
		};
		modal.querySelector(".form-modal-close").addEventListener("click", closeModal);
	}

	function setupAddFormModal() {
		if (document.body.classList.contains("login-page") || document.querySelector("body > form:not(.page-toolbar)")) return;

		const addLinks = document.querySelectorAll('a[href*="tambah.php"]');
		addLinks.forEach((link) => {
			link.addEventListener("click", async (event) => {
				event.preventDefault();
				if (document.querySelector(".form-modal")) return;

				try {
					const formPage = await fetch(link.href, { headers: { "X-Requested-With": "XMLHttpRequest" } });
					if (!formPage.ok) throw new Error("Form tidak dapat dimuat.");
					const documentText = await formPage.text();
					const parsed = new DOMParser().parseFromString(documentText, "text/html");
					const sourceForm = parsed.querySelector("form");
					if (!sourceForm) throw new Error("Form tidak ditemukan.");

					const modal = document.createElement("section");
					modal.className = "form-modal";
					modal.setAttribute("role", "dialog");
					modal.setAttribute("aria-modal", "true");
					const title = parsed.querySelector("h1, h2")?.textContent.trim() || "Tambah data";
					modal.innerHTML = `
						<header class="form-modal-header">
							<div><span class="form-modal-icon">✦</span><div><h2>${title}</h2><p>Lengkapi data berikut untuk melanjutkan.</p></div></div>
							<button class="form-modal-close" type="button" aria-label="Tutup form">×</button>
						</header>
						<div class="form-modal-body"></div>
					`;

					const form = document.importNode(sourceForm, true);
					form.action = link.href;
					modal.querySelector(".form-modal-body").appendChild(form);
					document.body.appendChild(modal);
					document.body.classList.add("form-page");
					modal.querySelector(".form-modal-close").addEventListener("click", () => {
						modal.classList.add("is-closing");
						window.setTimeout(() => {
							modal.remove();
							document.body.classList.remove("form-page");
						}, 260);
					});
				} catch (error) {
					window.location.href = link.href;
				}
			});
		});
	}

	function setupTableToolbar() {
		const normalize = (value) => value.toLocaleLowerCase("id-ID").replace(/\s+/g, " ").trim();

		document.querySelectorAll(".page-toolbar").forEach((toolbar) => {
			const table = toolbar.parentElement?.querySelector("table");
			if (!table) return;

			const rows = [...table.querySelectorAll("tr")].slice(1);
			const headers = [...table.querySelectorAll("tr:first-child th")].map((header) => header.textContent.trim().toLowerCase());
			const searchControl = toolbar.querySelector(".toolbar-search");
			const filterControl = toolbar.querySelector(".toolbar-filter");
			const countControl = toolbar.querySelector(".toolbar-count");
			if (!searchControl || !filterControl) return;
			const emptyRow = document.createElement("tr");
			emptyRow.className = "table-empty-row";
			emptyRow.hidden = true;
			emptyRow.innerHTML = `<td colspan="${headers.length}">Data yang dicari tidak ditemukan.</td>`;
			table.appendChild(emptyRow);

			const searchInput = searchControl;
			const searchToggle = document.createElement("button");
			searchToggle.className = "toolbar-search-toggle";
			searchToggle.type = "button";
			searchToggle.setAttribute("aria-expanded", String(Boolean(searchInput.value)));
			searchToggle.textContent = searchInput.value ? "Tutup" : "Cari";
			searchInput.hidden = !searchInput.value;

			const filterSelect = document.createElement("select");
			filterSelect.className = "toolbar-filter";
			filterSelect.setAttribute("aria-label", "Filter data");
			const filterText = filterControl.textContent.toLowerCase();
			let filterIndex = headers.findIndex((header) => header.includes("status"));
			if (filterText.includes("kategori")) filterIndex = headers.findIndex((header) => header.includes("kategori"));
			if (filterText.includes("peminjam")) filterIndex = headers.findIndex((header) => header.includes("nama"));
			if (filterIndex < 0 && filterText.includes("kategori")) filterIndex = 1;
			if (filterIndex < 0 && filterText.includes("peminjam")) filterIndex = 2;

			const values = filterIndex >= 0
				? [...new Set(rows.map((row) => row.cells[filterIndex]?.textContent.trim()).filter(Boolean))].sort()
				: [];
			filterSelect.add(new Option("Semua", ""));
			values.forEach((value) => filterSelect.add(new Option(value, value.toLowerCase())));
			toolbar.insertBefore(searchToggle, searchInput);
			filterControl.replaceWith(filterSelect);

			searchToggle.addEventListener("click", () => {
				const isOpen = !searchInput.hidden;
				searchInput.hidden = isOpen;
				searchToggle.setAttribute("aria-expanded", String(!isOpen));
				searchToggle.textContent = isOpen ? "Cari" : "Tutup";
				if (!isOpen) searchInput.focus();
			});

			const applyFilter = () => {
				const query = normalize(searchInput.value);
				const selected = filterSelect.value;
				let visible = 0;
				rows.forEach((row) => {
					const matchesSearch = normalize(row.textContent).includes(query);
					const cellValue = filterIndex >= 0 ? normalize(row.cells[filterIndex]?.textContent || "") : "";
					const matchesFilter = !selected || cellValue === selected;
					row.hidden = !(matchesSearch && matchesFilter);
					if (!row.hidden) visible += 1;
				});
				emptyRow.hidden = visible !== 0;
				if (countControl) countControl.textContent = `${visible} Data`;
			};

			searchInput.addEventListener("input", applyFilter);
			searchInput.addEventListener("keydown", (event) => {
				if (event.key === "Enter") applyFilter();
			});
			filterSelect.addEventListener("change", applyFilter);
		});
	}

	const palette = ["#15518b", "#c72d2d", "#101c2c", "#6e8fb1", "#75e057"];

	function setupCanvas(canvas) {
		const ratio = window.devicePixelRatio || 1;
		const bounds = canvas.getBoundingClientRect();
		canvas.width = Math.max(1, Math.floor(bounds.width * ratio));
		canvas.height = Math.max(1, Math.floor(bounds.height * ratio));

		const context = canvas.getContext("2d");
		context.scale(ratio, ratio);
		return { context, width: bounds.width, height: bounds.height };
	}

	function drawEmpty(context, width, height, text) {
		context.fillStyle = "#748092";
		context.font = "12px Trebuchet MS, sans-serif";
		context.textAlign = "center";
		context.fillText(text, width / 2, height / 2);
	}

	function drawLineChart(canvas, labels, values) {
		const { context, width, height } = setupCanvas(canvas);
		if (!values.length) {
			drawEmpty(context, width, height, "Belum ada data transaksi");
			return;
		}

		const padding = { top: 18, right: 12, bottom: 38, left: 38 };
		const chartWidth = width - padding.left - padding.right;
		const chartHeight = height - padding.top - padding.bottom;
		const maximum = Math.max(...values, 1);
		const slot = chartWidth / values.length;
		const progress = Math.min(1, Number(canvas.dataset.chartProgress || 1));

		context.font = "11px Trebuchet MS, sans-serif";
		context.textAlign = "right";
		context.strokeStyle = "#e5eaf0";
		context.fillStyle = "#748092";

		for (let row = 0; row <= 4; row += 1) {
			const y = padding.top + (chartHeight / 4) * row;
			context.beginPath();
			context.moveTo(padding.left, y);
			context.lineTo(width - padding.right, y);
			context.stroke();
			context.fillText(String(Math.round(maximum - (maximum / 4) * row)), padding.left - 8, y + 4);
		}

		context.beginPath();
		values.forEach((value, index) => {
			const x = padding.left + slot * (index + .5);
			const targetY = padding.top + chartHeight - (value / maximum) * chartHeight;
			const y = padding.top + chartHeight + (targetY - (padding.top + chartHeight)) * progress;
			if (index === 0) context.moveTo(x, y);
			else context.lineTo(x, y);
		});
		context.strokeStyle = "#d5aa4b";
		context.lineWidth = 3;
		context.stroke();

		values.forEach((value, index) => {
			const x = padding.left + slot * (index + .5);
			const targetY = padding.top + chartHeight - (value / maximum) * chartHeight;
			const y = padding.top + chartHeight + (targetY - (padding.top + chartHeight)) * progress;
			context.beginPath();
			context.fillStyle = "#fff";
			context.arc(x, y, 5, 0, Math.PI * 2);
			context.fill();
			context.strokeStyle = "#b98927";
			context.lineWidth = 3;
			context.stroke();
			context.fillStyle = "#748092";
			context.textAlign = "center";
			context.fillText(labels[index], x, height - 14);
		});
	}

	function drawDonutChart(canvas, labels, values) {
		const { context, width, height } = setupCanvas(canvas);
		if (!values.length || values.every((value) => value === 0)) {
			drawEmpty(context, width, height, "Belum ada data kategori");
			return;
		}

		const total = values.reduce((sum, value) => sum + value, 0);
		const radius = Math.min(height, width * .55) * .32;
		const centerX = width * .36;
		const centerY = height * .5;
		let start = -Math.PI / 2;

		values.forEach((value, index) => {
			const angle = (value / total) * Math.PI * 2;
			if (start + angle * progress <= start) return;
			context.beginPath();
			context.moveTo(centerX, centerY);
			context.arc(centerX, centerY, radius, start, start + angle * progress);
			context.closePath();
			context.fillStyle = palette[index % palette.length];
			context.fill();
			start += angle;
		});

		context.beginPath();
		context.arc(centerX, centerY, radius * .58, 0, Math.PI * 2);
		context.fillStyle = "#fff";
		context.fill();

		context.font = "11px Trebuchet MS, sans-serif";
		labels.slice(0, 6).forEach((label, index) => {
			if (progress < 1) return;
			const y = 24 + index * 28;
			context.fillStyle = palette[index % palette.length];
			context.fillRect(width * .63, y - 8, 8, 8);
			context.fillStyle = "#506072";
			context.textAlign = "left";
			context.fillText(label, width * .63 + 15, y);
		});
	}

	function renderCharts() {
		const data = window.sipalabCharts;
		if (!data) return;

		const statusCanvas = document.getElementById("statusChart");
		const quantityCanvas = document.getElementById("quantityChart");
		if (quantityCanvas) drawLineChart(quantityCanvas, data.kategori.labels, data.kategori.values);
		if (statusCanvas) drawDonutChart(statusCanvas, data.status.labels, data.status.values);
	}

	function animateCharts() {
		const canvases = [document.getElementById("quantityChart"), document.getElementById("statusChart")].filter(Boolean);
		if (!window.sipalabCharts || !canvases.length) return;
		const startedAt = performance.now();
		const duration = 900;
		const frame = (now) => {
			const progress = Math.min(1, (now - startedAt) / duration);
			const eased = 1 - Math.pow(1 - progress, 3);
			canvases.forEach((canvas) => { canvas.dataset.chartProgress = eased; });
			renderCharts();
			if (progress < 1) window.requestAnimationFrame(frame);
		};
		window.requestAnimationFrame(frame);
	}

	setupPageLoader();
	setupLoginTransition();
	setupLogoutTransition();
	setupDeleteConfirm();
	addSharedSideMenu();
	setupSidebarDrawer();
	setupFormModal();
	setupAddFormModal();
	setupTableToolbar();
	window.addEventListener("resize", renderCharts);
	renderCharts();
	animateCharts();
})();