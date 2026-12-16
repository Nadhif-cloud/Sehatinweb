// script.js - Sehatin Interactive JavaScript
document.addEventListener('DOMContentLoaded', () => {
  // Task 1: Atur alamat server API agar jalan di port 8000 maupun saat dibuka dari port 3000.
  const isValidApiOrigin = (rawUrl) => {
    try {
      const parsed = new URL(rawUrl);
      return (parsed.protocol === 'http:' || parsed.protocol === 'https:')
        && !parsed.username
        && !parsed.password
        && parsed.pathname === '/';
    } catch (_) {
      return false;
    }
  };

  const defaultApiBaseUrl = () => {
    const fallback = window.location.port === '8000'
      ? window.location.origin
      : `http://${window.location.hostname || 'localhost'}:8000`;

    const saved = localStorage.getItem('sehatin_api_base_url');
    if (saved) {
      const normalized = saved.replace(/\/+$/, '');
      if (isValidApiOrigin(`${normalized}/`)) {
        return normalized;
      }
      localStorage.removeItem('sehatin_api_base_url');
    }

    return fallback;
  };

  let apiBaseUrl = defaultApiBaseUrl();

  // API program kesehatan: baca konfigurasi JSON, lalu minta data resep dari REST API.
  const programApiStatus = document.getElementById('program-api-status');
  const programApiList = document.getElementById('program-api-list');
  const programApiName = document.getElementById('program-api-name');

  const setProgramApiStatus = (message, state) => {
    if (!programApiStatus) return;

    programApiStatus.textContent = message;
    programApiStatus.className = 'mb-6 text-center text-sm';
    programApiStatus.setAttribute('role', state === 'error' ? 'alert' : 'status');

    if (state === 'error') {
      programApiStatus.classList.add('text-red-700');
    } else if (state === 'success') {
      programApiStatus.classList.add('text-emerald-700');
    } else {
      programApiStatus.classList.add('text-slate-500');
    }
  };

  const showProgramApiError = (message) => {
    if (programApiList) {
      const errorMessage = document.createElement('p');
      errorMessage.className = 'md:col-span-3 rounded-2xl border border-red-200 bg-red-50 p-6 text-center text-sm text-red-700';
      errorMessage.textContent = message;
      programApiList.replaceChildren(errorMessage);
    }
    setProgramApiStatus('Data program tidak dapat ditampilkan.', 'error');
    console.error(message);
  };

  const addRecipeDetail = (card, label, value) => {
    const detail = document.createElement('p');
    detail.className = 'text-xs text-slate-500';
    detail.textContent = `${label}: ${value}`;
    card.append(detail);
  };

  const renderProgramRecipes = (recipes) => {
    if (!programApiList) return;

    // Buat elemen DOM satu per satu agar teks dari API tidak diperlakukan sebagai HTML.
    const recipeCards = recipes.map((recipe) => {
      const card = document.createElement('article');
      card.className = 'overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-shadow hover:shadow-md';

      const image = document.createElement('img');
      image.className = 'h-48 w-full object-cover';
      image.src = recipe.image;
      image.alt = `Foto ${recipe.name}`;
      image.loading = 'lazy';
      card.append(image);

      const content = document.createElement('div');
      content.className = 'space-y-3 p-6';

      const cuisine = document.createElement('p');
      cuisine.className = 'text-xs font-bold uppercase tracking-wide text-[#007789]';
      cuisine.textContent = `${recipe.cuisine} • ${recipe.mealType.join(', ')}`;
      content.append(cuisine);

      const title = document.createElement('h3');
      title.className = 'text-base font-bold text-slate-900';
      title.textContent = recipe.name;
      content.append(title);

      addRecipeDetail(content, 'Kalori', `${recipe.caloriesPerServing} kcal / sajian`);
      addRecipeDetail(content, 'Waktu memasak', `${recipe.prepTimeMinutes + recipe.cookTimeMinutes} menit`);
      addRecipeDetail(content, 'Bahan', recipe.ingredients.slice(0, 4).join(', '));
      card.append(content);
      return card;
    });

    programApiList.replaceChildren(...recipeCards);
  };

  const loadProgramRecipes = async () => {
    if (!programApiStatus || !programApiList) return;

    setProgramApiStatus('Memuat rekomendasi menu dari API...', 'loading');
    programApiList.replaceChildren();

    let config;
    try {
      // program.json menyimpan nama API dan URL endpoint agar konfigurasi mudah ditemukan.
      const configUrl = window.location.port === '8000'
        ? 'data/program.json'
        : `${apiBaseUrl}/data/program.json`;
      const configResponse = await fetch(configUrl);
      if (!configResponse.ok) {
        throw new Error(`Konfigurasi program gagal dimuat (HTTP ${configResponse.status}).`);
      }

      config = await configResponse.json();

      if (Array.isArray(config.recipes) && !config.apiUrl && !config.apiName) {
        if (programApiName) programApiName.textContent = 'Data lokal';
        renderProgramRecipes(config.recipes);
        setProgramApiStatus(`Berhasil memuat ${config.recipes.length} menu dari data lokal.`, 'success');
        return;
      }

      if (typeof config.apiUrl !== 'string' || typeof config.apiName !== 'string') {
        throw new Error('Konfigurasi data/program.json belum memiliki apiUrl dan apiName yang valid.');
      }
    } catch (error) {
      const message = error instanceof Error
        ? error.message
        : 'Terjadi kesalahan saat membaca konfigurasi data/program.json.';
      showProgramApiError(message);
      return;
    }

    if (programApiName) programApiName.textContent = config.apiName;

    // Fetch ke REST API menerima response JSON, lalu datanya diteruskan ke fungsi render.
    let response;
    try {
      response = await fetch(config.apiUrl);
    } catch (error) {
      showProgramApiError('Tidak dapat terhubung ke API. Periksa koneksi internet, lalu coba lagi.');
      return;
    }

    if (!response.ok) {
      if (response.status === 404) {
        showProgramApiError('Data menu tidak ditemukan (404). Periksa endpoint API pada data/program.json.');
      } else {
        showProgramApiError(`Request API gagal dengan HTTP ${response.status}. Silakan coba lagi nanti.`);
      }
      return;
    }

    let data;
    try {
      data = await response.json();
    } catch (error) {
      showProgramApiError('Response API tidak dapat dibaca sebagai JSON.');
      return;
    }

    if (!Array.isArray(data.recipes)) {
      showProgramApiError('Format response API tidak sesuai: daftar resep tidak ditemukan.');
      return;
    }
    if (data.recipes.length === 0) {
      setProgramApiStatus('Request berhasil, tetapi API belum memiliki data menu untuk ditampilkan.', 'success');
      return;
    }

    renderProgramRecipes(data.recipes);
    setProgramApiStatus(`Berhasil memuat ${data.recipes.length} menu dari API.`, 'success');
  };

  loadProgramRecipes();

  // 0. SINKRONISASI STATUS LOGIN PADA NAVBAR LANDING PAGE
  const syncNavbarAuthState = async () => {
    const desktopAuth = document.getElementById('nav-auth-desktop');
    const mobileAuth = document.getElementById('nav-auth-mobile');
    if (!desktopAuth && !mobileAuth) return;

    // Kalau dibuka bukan dari port 8000, arahkan link login/daftar ke server Laravel.
    if (window.location.port !== '8000') {
      document.querySelectorAll('a[href="/login"], a[href="/register"], a[href="/welcome"], a[href="/programs"]').forEach((anchor) => {
        const path = anchor.getAttribute('href');
        if (path) anchor.href = `${apiBaseUrl}${path}`;
      });
      return;
    }

    try {
      const res = await fetch('/auth/status', {
        headers: { 'Accept': 'application/json' },
        credentials: 'same-origin',
      });
      if (!res.ok) return;

      const authData = await res.json();
      if (!authData.authenticated || !authData.user) return;

      if (desktopAuth) {
        desktopAuth.replaceChildren();

        const welcomeLink = document.createElement('a');
        welcomeLink.href = authData.welcome_url || '/welcome';
        welcomeLink.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-xl font-semibold text-xs bg-teal-50 text-[#007789] border border-teal-200 hover:bg-teal-100 transition-all';
        welcomeLink.textContent = `Ruang ${authData.user.name.split(' ')[0]}`;

        const manageLink = document.createElement('a');
        manageLink.href = authData.programs_url || '/programs';
        manageLink.className = 'inline-flex items-center justify-center px-4 py-2.5 rounded-xl font-bold text-xs bg-amber-400 hover:bg-amber-500 text-slate-900 shadow-sm transition-all';
        manageLink.textContent = 'Kelola Program';

        desktopAuth.append(welcomeLink, manageLink);
      }

      if (mobileAuth) {
        mobileAuth.replaceChildren();

        const welcomeMobile = document.createElement('a');
        welcomeMobile.href = authData.welcome_url || '/welcome';
        welcomeMobile.className = 'block w-full bg-teal-50 text-[#007789] font-semibold py-2.5 rounded-xl text-center text-sm border border-teal-200';
        welcomeMobile.textContent = 'Ruang Sambutan';

        const manageMobile = document.createElement('a');
        manageMobile.href = authData.programs_url || '/programs';
        manageMobile.className = 'block w-full bg-amber-400 text-slate-900 font-bold py-2.5 rounded-xl text-center text-sm';
        manageMobile.textContent = 'Kelola Program';

        mobileAuth.append(welcomeMobile, manageMobile);
      }
    } catch (_) {
      // Tetap gunakan tombol Masuk & Daftar default bila dijalankan tanpa server Laravel
    }
  };

  syncNavbarAuthState();

  // Week 13: Hubungkan frontend dengan API program (CORS, Fetch, dan CRUD).
  const originLabel = document.getElementById('api-origin-label');
  const baseUrlInput = document.getElementById('api-base-url-input');
  const baseUrlApplyBtn = document.getElementById('api-base-url-apply');
  const authBadge = document.getElementById('api-auth-badge');
  const loginPanel = document.getElementById('api-login-panel');
  const loginForm = document.getElementById('api-login-form');
  const loginEmailInput = document.getElementById('api-login-email');
  const loginPasswordInput = document.getElementById('api-login-password');
  const loginFeedback = document.getElementById('api-login-feedback');
  const demoFillBtn = document.getElementById('api-demo-fill-btn');

  const crudWorkspace = document.getElementById('api-crud-workspace');
  const apiUserNameEl = document.getElementById('api-user-name');
  const crudStatusEl = document.getElementById('api-crud-status');
  const refreshBtn = document.getElementById('api-refresh-btn');
  const openCreateBtn = document.getElementById('api-open-create-btn');
  const apiLogoutBtn = document.getElementById('api-logout-btn');

  const formPanel = document.getElementById('api-form-panel');
  const formMethodTag = document.getElementById('api-form-method-tag');
  const formTitleEl = document.getElementById('api-form-title');
  const formCancelBtn = document.getElementById('api-form-cancel-btn');
  const programForm = document.getElementById('api-program-form');
  const programIdInput = document.getElementById('api-program-id');
  const programNamaInput = document.getElementById('api-program-nama');
  const programDeskripsiInput = document.getElementById('api-program-deskripsi');
  const programImageInput = document.getElementById('api-program-image');
  const formFeedbackEl = document.getElementById('api-form-feedback');
  const programListEl = document.getElementById('api-program-list');

  const detailModal = document.getElementById('api-detail-modal');
  const detailCloseBtn = document.getElementById('api-detail-close');
  const detailImageWrap = document.getElementById('api-detail-image-wrap');
  const detailImage = document.getElementById('api-detail-image');
  const detailIdEl = document.getElementById('api-detail-id');
  const detailNamaEl = document.getElementById('api-detail-nama');
  const detailDeskripsiEl = document.getElementById('api-detail-deskripsi');
  const detailPathEl = document.getElementById('api-detail-path');

  const getJwtToken = () => localStorage.getItem('sehatin_jwt_token') || '';
  const setJwtToken = (token) => {
    if (token) {
      localStorage.setItem('sehatin_jwt_token', token);
    } else {
      localStorage.removeItem('sehatin_jwt_token');
    }
  };

  const setCrudStatus = (message, tone = 'info') => {
    if (!crudStatusEl) return;
    crudStatusEl.textContent = message;
    crudStatusEl.className = 'text-xs';
    if (tone === 'error') {
      crudStatusEl.classList.add('text-red-600', 'font-semibold');
    } else if (tone === 'success') {
      crudStatusEl.classList.add('text-emerald-700', 'font-semibold');
    } else {
      crudStatusEl.classList.add('text-slate-500');
    }
  };

  const setFormFeedback = (message, isError = false) => {
    if (!formFeedbackEl) return;
    formFeedbackEl.textContent = message;
    formFeedbackEl.className = isError
      ? 'text-xs text-red-600 font-semibold'
      : 'text-xs text-emerald-700 font-semibold';
  };

  const syncAuthPanels = (isAuthenticated, user = null) => {
    if (authBadge) {
      if (isAuthenticated) {
        authBadge.textContent = 'Terautentikasi JWT';
        authBadge.className = 'inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800';
      } else {
        authBadge.textContent = 'Belum Login API';
        authBadge.className = 'inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800';
      }
    }

    if (loginPanel) loginPanel.classList.toggle('hidden', isAuthenticated);
    if (crudWorkspace) crudWorkspace.classList.toggle('hidden', !isAuthenticated);
    if (apiUserNameEl && user?.name) {
      apiUserNameEl.textContent = user.name;
    }
  };

  // Task 2: Tampilkan daftar program dari data JSON hasil API ke halaman.
  const renderProgramList = (programs) => {
    if (!programListEl) return;

    if (!Array.isArray(programs) || programs.length === 0) {
      const emptyBox = document.createElement('div');
      emptyBox.className = 'sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500';
      emptyBox.textContent = 'Belum ada program kesehatan di database. Klik "+ Tambah Program" untuk membuat program baru.';
      programListEl.replaceChildren(emptyBox);
      return;
    }

    const cards = programs.map((program) => {
      const card = document.createElement('article');
      card.className = 'bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-all flex flex-col justify-between';

      const top = document.createElement('div');

      // Tampilkan foto program jika ada, kalau belum ada tampilkan kotak pengganti.
      if (program.image) {
        const img = document.createElement('img');
        img.src = `${apiBaseUrl}/storage/${program.image}`;
        img.alt = program.nama;
        img.loading = 'lazy';
        img.className = 'w-full h-44 object-cover bg-slate-100';
        top.append(img);
      } else {
        const fallback = document.createElement('div');
        fallback.className = 'w-full h-44 bg-gradient-to-br from-teal-50 to-slate-100 flex items-center justify-center text-xs font-bold text-[#007789]';
        fallback.textContent = 'Program Kesehatan Sehatin';
        top.append(fallback);
      }

      const body = document.createElement('div');
      body.className = 'p-5 space-y-2';

      const idBadge = document.createElement('span');
      idBadge.className = 'inline-block text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-teal-50 text-[#007789]';
      idBadge.textContent = `Program #${program.id}`;

      const title = document.createElement('h3');
      title.className = 'text-base font-bold text-slate-900';
      title.textContent = program.nama;

      const desc = document.createElement('p');
      desc.className = 'text-xs text-slate-500 leading-relaxed line-clamp-3';
      desc.textContent = program.deskripsi;

      body.append(idBadge, title, desc);
      top.append(body);

      const footer = document.createElement('div');
      footer.className = 'px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center gap-2';

      const viewBtn = document.createElement('button');
      viewBtn.type = 'button';
      viewBtn.className = 'px-3 py-1.5 rounded-lg bg-teal-50 hover:bg-teal-100 text-[#007789] text-xs font-bold transition-colors cursor-pointer';
      viewBtn.textContent = 'Lihat';
      viewBtn.addEventListener('click', () => openProgramDetail(program.id));

      const editBtn = document.createElement('button');
      editBtn.type = 'button';
      editBtn.className = 'px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-bold transition-colors cursor-pointer';
      editBtn.textContent = 'Edit';
      editBtn.addEventListener('click', () => openEditForm(program));

      const deleteBtn = document.createElement('button');
      deleteBtn.type = 'button';
      deleteBtn.className = 'ml-auto px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold transition-colors cursor-pointer';
      deleteBtn.textContent = 'Hapus';
      deleteBtn.addEventListener('click', () => deleteProgram(program.id, program.nama));

      footer.append(viewBtn, editBtn, deleteBtn);
      card.append(top, footer);
      return card;
    });

    programListEl.replaceChildren(...cards);
  };

  // Task 2: Ambil data program lewat Fetch GET API dengan token JWT.
  const fetchPrograms = async () => {
    const token = getJwtToken();
    if (!token) {
      syncAuthPanels(false);
      return;
    }

    setCrudStatus('Mengambil data program dari REST API...');
    try {
      const response = await fetch(`${apiBaseUrl}/api/programs`, {
        headers: {
          'Authorization': `Bearer ${token}`,
          'Accept': 'application/json',
        },
      });

      if (response.status === 401) {
        setJwtToken('');
        syncAuthPanels(false);
        if (loginFeedback) {
          loginFeedback.textContent = 'Token JWT kedaluwarsa atau tidak valid. Silakan login ulang.';
          loginFeedback.className = 'text-xs text-red-600 font-semibold';
        }
        return;
      }

      if (!response.ok) {
        throw new Error(`Request gagal dengan HTTP ${response.status}`);
      }

      const data = await response.json();
      renderProgramList(data.data);
      setCrudStatus(`Berhasil memuat ${data.data.length} program dari ${apiBaseUrl}/api/programs.`, 'success');
    } catch (error) {
      setCrudStatus(`Gagal terhubung ke API (${error instanceof Error ? error.message : 'Periksa CORS/server'}).`, 'error');
    }
  };

  // Task 3: Ambil detail satu program untuk ditampilkan di popup.
  const openProgramDetail = async (id) => {
    const token = getJwtToken();
    if (!token || !detailModal) return;

    try {
      const response = await fetch(`${apiBaseUrl}/api/programs/${id}`, {
        headers: {
          'Authorization': `Bearer ${token}`,
          'Accept': 'application/json',
        },
      });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);

      const result = await response.json();
      const program = result.data;

      if (detailIdEl) detailIdEl.textContent = `ID #${program.id}`;
      if (detailNamaEl) detailNamaEl.textContent = program.nama;
      if (detailDeskripsiEl) detailDeskripsiEl.textContent = program.deskripsi;
      if (detailPathEl) detailPathEl.textContent = program.image ? `Path storage: ${program.image}` : 'Tanpa gambar terlampir';

      if (detailImageWrap && detailImage) {
        if (program.image) {
          detailImage.src = `${apiBaseUrl}/storage/${program.image}`;
          detailImage.alt = program.nama;
          detailImageWrap.classList.remove('hidden');
        } else {
          detailImageWrap.classList.add('hidden');
        }
      }

      detailModal.classList.remove('hidden');
    } catch (error) {
      setCrudStatus(`Gagal memuat detail program #${id}: ${error instanceof Error ? error.message : 'Error'}`, 'error');
    }
  };

  const openCreateForm = () => {
    if (!formPanel) return;
    if (programIdInput) programIdInput.value = '';
    if (programNamaInput) programNamaInput.value = '';
    if (programDeskripsiInput) programDeskripsiInput.value = '';
    if (programImageInput) programImageInput.value = '';
    if (formMethodTag) formMethodTag.textContent = 'POST /api/programs';
    if (formTitleEl) formTitleEl.textContent = 'Tambah Program Baru';
    if (formFeedbackEl) formFeedbackEl.textContent = '';
    formPanel.classList.remove('hidden');
    programNamaInput?.focus();
  };

  const openEditForm = (program) => {
    if (!formPanel) return;
    if (programIdInput) programIdInput.value = String(program.id);
    if (programNamaInput) programNamaInput.value = program.nama;
    if (programDeskripsiInput) programDeskripsiInput.value = program.deskripsi;
    if (programImageInput) programImageInput.value = '';
    if (formMethodTag) formMethodTag.textContent = `PUT /api/programs/${program.id}`;
    if (formTitleEl) formTitleEl.textContent = `Edit Program #${program.id}`;
    if (formFeedbackEl) formFeedbackEl.textContent = '';
    formPanel.classList.remove('hidden');
    programNamaInput?.focus();
  };

  // Task 3: Hapus program yang dipilih lewat DELETE API.
  const deleteProgram = async (id, nama) => {
    const token = getJwtToken();
    if (!token) return;
    if (!confirm(`Hapus program "${nama}" dari REST API?`)) return;

    try {
      const response = await fetch(`${apiBaseUrl}/api/programs/${id}`, {
        method: 'DELETE',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Accept': 'application/json',
        },
      });
      const data = await response.json();
      if (!response.ok) {
        throw new Error(data.message || `HTTP ${response.status}`);
      }

      setCrudStatus(data.message || 'Program berhasil dihapus.', 'success');
      await fetchPrograms();
    } catch (error) {
      setCrudStatus(`Gagal menghapus program: ${error instanceof Error ? error.message : 'Error'}`, 'error');
    }
  };

  // Tampilkan alamat asal browser dan alamat server API di halaman.
  if (originLabel) originLabel.textContent = window.location.origin;
  if (baseUrlInput) baseUrlInput.value = apiBaseUrl;

  baseUrlApplyBtn?.addEventListener('click', () => {
    const nextUrl = (baseUrlInput?.value || '').trim().replace(/\/+$/, '');
    if (!nextUrl || !isValidApiOrigin(`${nextUrl}/`)) {
      if (baseUrlInput) baseUrlInput.value = apiBaseUrl;
      if (loginFeedback) {
        loginFeedback.textContent = `Format URL API tidak valid. Tetap menggunakan ${apiBaseUrl}`;
        loginFeedback.className = 'text-xs text-red-600 font-semibold';
      }
      return;
    }
    apiBaseUrl = nextUrl;
    localStorage.setItem('sehatin_api_base_url', apiBaseUrl);
    if (getJwtToken()) {
      fetchPrograms();
    } else if (loginFeedback) {
      loginFeedback.textContent = `Target API diarahkan ke ${apiBaseUrl}`;
      loginFeedback.className = 'text-xs text-[#007789] font-semibold';
    }
  });

  demoFillBtn?.addEventListener('click', () => {
    if (loginEmailInput) loginEmailInput.value = 'user@example.com';
    if (loginPasswordInput) loginPasswordInput.value = 'password';
  });

  // Kirim email & password ke API login untuk mendapatkan token JWT.
  loginForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const email = loginEmailInput?.value.trim() || '';
    const password = loginPasswordInput?.value || '';

    if (loginFeedback) {
      loginFeedback.textContent = 'Mengautentikasi ke /api/login...';
      loginFeedback.className = 'text-xs text-slate-500';
    }

    try {
      const response = await fetch(`${apiBaseUrl}/api/login`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ email, password }),
      });

      const data = await response.json();
      if (!response.ok) {
        throw new Error(data.message || 'Login API gagal.');
      }

      setJwtToken(data.access_token);
      syncAuthPanels(true, data.user);
      await fetchPrograms();
    } catch (error) {
      if (loginFeedback) {
        loginFeedback.textContent = error instanceof Error ? error.message : 'Gagal menghubungi server API.';
        loginFeedback.className = 'text-xs text-red-600 font-semibold';
      }
    }
  });

  // Task 3: Simpan data baru (POST) atau simpan perubahan (PUT) ke API.
  programForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const token = getJwtToken();
    if (!token) return;

    const id = programIdInput?.value.trim() || '';
    const nama = programNamaInput?.value.trim() || '';
    const deskripsi = programDeskripsiInput?.value.trim() || '';
    const file = programImageInput?.files?.[0] || null;
    const isEdit = id !== '';

    setFormFeedback(isEdit ? 'Memperbarui program...' : 'Menyimpan program...');

    try {
      let url = isEdit ? `${apiBaseUrl}/api/programs/${id}` : `${apiBaseUrl}/api/programs`;
      let method = isEdit ? 'PUT' : 'POST';
      const headers = {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json',
      };
      let body;

      if (file) {
        // Pakai FormData kalau ada file gambar yang diupload; kalau edit tambahkan _method=PUT.
        const formData = new FormData();
        formData.append('nama', nama);
        formData.append('deskripsi', deskripsi);
        formData.append('image', file);
        if (isEdit) {
          formData.append('_method', 'PUT');
          method = 'POST';
        }
        body = formData;
      } else {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify({ nama, deskripsi });
      }

      const response = await fetch(url, { method, headers, body });
      const result = await response.json();

      if (!response.ok) {
        const firstError = result.errors ? Object.values(result.errors).flat()[0] : null;
        throw new Error(firstError || result.message || `HTTP ${response.status}`);
      }

      formPanel?.classList.add('hidden');
      setCrudStatus(result.message || 'Perubahan berhasil disimpan.', 'success');
      await fetchPrograms();
    } catch (error) {
      setFormFeedback(error instanceof Error ? error.message : 'Gagal menyimpan program.', true);
    }
  });

  refreshBtn?.addEventListener('click', fetchPrograms);
  openCreateBtn?.addEventListener('click', openCreateForm);
  formCancelBtn?.addEventListener('click', () => formPanel?.classList.add('hidden'));
  detailCloseBtn?.addEventListener('click', () => detailModal?.classList.add('hidden'));
  detailModal?.addEventListener('click', (event) => {
    if (event.target === detailModal) detailModal.classList.add('hidden');
  });

  apiLogoutBtn?.addEventListener('click', async () => {
    const token = getJwtToken();
    try {
      if (token) {
        await fetch(`${apiBaseUrl}/api/logout`, {
          method: 'POST',
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json',
          },
        });
      }
    } catch (_) {
      // Tetap bersihkan token di browser meski server tidak terjangkau
    }
    setJwtToken('');
    formPanel?.classList.add('hidden');
    syncAuthPanels(false);
    if (loginFeedback) {
      loginFeedback.textContent = 'Token JWT berhasil dihapus.';
      loginFeedback.className = 'text-xs text-slate-500';
    }
  });

  // Kalau browser masih punya token JWT tersimpan, langsung ambil data program.
  if (crudWorkspace && getJwtToken()) {
    fetch(`${apiBaseUrl}/api/me`, {
      headers: {
        'Authorization': `Bearer ${getJwtToken()}`,
        'Accept': 'application/json',
      },
    })
      .then((res) => (res.ok ? res.json() : Promise.reject(new Error('Unauthorized'))))
      .then((me) => {
        syncAuthPanels(true, me.user);
        fetchPrograms();
      })
      .catch(() => {
        setJwtToken('');
        syncAuthPanels(false);
      });
  } else if (crudWorkspace) {
    syncAuthPanels(false);
  }

  // 1. NAVBAR SCROLL EFFECT & ACTIVE SECTION HIGHLIGHT
  const headerNav = document.getElementById('navbar-header');
  const navLinks = document.querySelectorAll('.nav-link');
  const sections = document.querySelectorAll('section[id]');
  const mobileMenuBtn = document.getElementById('mobile-menu-btn');
  const mobileMenu = document.getElementById('mobile-menu');

  window.addEventListener('scroll', () => {
    // Toggle scrolled navbar state
    if (window.scrollY > 20) {
      headerNav?.classList.add('navbar-scrolled');
    } else {
      headerNav?.classList.remove('navbar-scrolled');
    }

    // Highlight active link berdasarkan posisi scroll pengguna
    let currentSectionId = 'hero';
    const scrollPosition = window.scrollY + 120;

    sections.forEach((section) => {
      const sectionTop = section.offsetTop;
      const sectionHeight = section.offsetHeight;
      if (scrollPosition >= sectionTop && scrollPosition < sectionTop + sectionHeight) {
        currentSectionId = section.getAttribute('id');
      }
    });

    navLinks.forEach((link) => {
      link.classList.remove('active');
      if (link.getAttribute('href') === `#${currentSectionId}`) {
        link.classList.add('active');
      }
    });
  });

  // 2. MOBILE MENU TOGGLE (CLICK EVENT)
  if (mobileMenuBtn && mobileMenu) {
    mobileMenuBtn.addEventListener('click', () => {
      mobileMenu.classList.toggle('active');
    });

    // Tutup menu mobile ketika salah satu tautan diklik
    const mobileLinks = mobileMenu.querySelectorAll('a');
    mobileLinks.forEach((link) => {
      link.addEventListener('click', () => {
        mobileMenu.classList.remove('active');
      });
    });
  }

  //EVENT HANDLING - CLICK, INPUT, & SUBMIT (KALKULATOR BMI & KALORI)
  const calcForm = document.getElementById('bmi-form');
  const tinggiInput = document.getElementById('calc-tinggi');
  const beratInput = document.getElementById('calc-berat');
  const usiaInput = document.getElementById('calc-usia');
  const aktivitasSelect = document.getElementById('calc-aktivitas');
  const calcPlaceholder = document.getElementById('calc-result-placeholder');
  const calcResultBox = document.getElementById('calc-result-box');
  const bmiResultEl = document.getElementById('calc-result-bmi');
  const kategoriResultEl = document.getElementById('calc-result-kategori');
  const kaloriResultEl = document.getElementById('calc-result-kalori');

  let isCalculated = false;

  // A. CLICK EVENT: Navigasi tombol & tautan langsung ke kalkulator dengan efek visual
  const calcTriggerLinks = document.querySelectorAll('a[href="#kalkulator"]');
  calcTriggerLinks.forEach((link) => {
    link.addEventListener('click', () => {
      if (calcForm) {
        calcForm.classList.add('highlight');
        setTimeout(() => {
          calcForm.classList.remove('highlight');
        }, 1200);
      }
    });
  });

  // B. INPUT EVENT: Menangkap aksi ketik/input pengguna tanpa memunculkan hasil otomatis
  const formInputs = [tinggiInput, beratInput, usiaInput, aktivitasSelect];
  formInputs.forEach((input) => {
    input?.addEventListener('input', () => {
      // Jika data telah diubah setelah sebelumnya dihitung,
      // sembunyikan hasil lama dan tampilkan kembali petunjuk submit
      if (isCalculated) {
        if (calcResultBox) calcResultBox.classList.add('hidden');
        if (calcPlaceholder) calcPlaceholder.classList.remove('hidden');
        isCalculated = false;
      }
    });
  });

  //Menghitung & menampilkan hasil hanya ketika user menekan tombol submit
  if (calcForm) {
    calcForm.addEventListener('submit', (event) => {
      event.preventDefault(); // Mencegah reload halaman

      if (!tinggiInput || !beratInput) return;

      const heightCm = parseFloat(tinggiInput.value) || 0;
      const weightKg = parseFloat(beratInput.value) || 0;
      const age = parseFloat(usiaInput?.value || 21);
      const activityMultiplier = parseFloat(aktivitasSelect?.value || 1.375);

      // Validasi data input
      if (heightCm <= 0 || weightKg <= 0 || age <= 0) {
        alert('Silakan masukkan tinggi badan, berat badan, dan usia yang valid!');
        return;
      }

      //Hitung Indeks Massa Tubuh (BMI)
      const heightM = heightCm / 100; //mengubah satuan TB dari cm - m
      const bmi = (weightKg / (heightM * heightM)).toFixed(1); //membagi BB dengan kuadrat TB lalu dibulatkan: 1 angka desimal

      let category = 'Berat Badan Ideal (Normal)';
      let badgeClass = 'badge-ideal';

      if (bmi < 18.5) {
        category = 'Kurang (Underweight)';
        badgeClass = 'badge-underweight';
      } else if (bmi >= 18.5 && bmi <= 24.9) {
        category = 'Berat Badan Ideal (Normal)';
        badgeClass = 'badge-ideal';
      } else if (bmi >= 25 && bmi <= 29.9) {
        category = 'Kelebihan (Overweight)';
        badgeClass = 'badge-overweight';
      } else {
        category = 'Obesitas';
        badgeClass = 'badge-obese';
      }

      // Hitung Estimasi Kalori Harian (Rumus Mifflin-St Jeor)
      const bmr = 10 * weightKg + 6.25 * heightCm - 5 * age + 5;
      const tdee = Math.round(bmr * activityMultiplier);

      // Manipulasi DOM untuk menampilkan hasil perhitungan
      if (bmiResultEl) bmiResultEl.textContent = bmi;
      if (kategoriResultEl) {
        kategoriResultEl.textContent = category;
        kategoriResultEl.className = `result-badge ${badgeClass}`;
      }
      if (kaloriResultEl) {
        kaloriResultEl.textContent = `${tdee.toLocaleString('id-ID')} kcal / hari`;
      }

      // Sembunyikan placeholder dan tampilkan box hasil
      if (calcPlaceholder) calcPlaceholder.classList.add('hidden');
      if (calcResultBox) {
        calcResultBox.classList.remove('hidden');
      }

      isCalculated = true;
    });
  }
});
