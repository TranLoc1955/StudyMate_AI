/**
 * StudyMate AI - Frontend Application Controller
 * Pure Vanilla JavaScript (ES6)
 * Style: Modern SaaS Minimalist Monochrome
 */

class StudyMateApp {
  constructor() {
    this.currentUser = window.api.getUser();
    
    // Determine active view from URL hash, or localStorage, or default to dashboard
    const validViews = ['dashboard', 'library', 'assistant', 'quiz', 'flashcards', 'productivity', 'roadmaps', 'settings', 'admin'];
    const hash = window.location.hash.replace('#', '');
    const savedView = localStorage.getItem('studymate_current_view');
    
    if (validViews.includes(hash)) {
      this.currentView = hash;
    } else if (validViews.includes(savedView)) {
      this.currentView = savedView;
    } else {
      this.currentView = 'dashboard';
    }

    this.activeConversationId = null;
    this.activeQuiz = null;
    this.quizStartTime = null;
    this.lastQuizResult = null;
    this.quizTimerInterval = null;
    this.pomodoroDurationMinutes = 25;
    this.pomodoroTimeLeft = 25 * 60;
    this.pomodoroTimer = null;
    this.pomodoroMode = 'pomodoro_focus';
    this.activeFlashcardIndex = 0;
    this.activeFlashcards = [];
    this.activeFlashcardSetId = null;
    this.libraryScope = 'personal';
    this.taxonomyTree = null;
    this.accessibleDocs = [];
    this.cachedTasks = [];
    this.cachedNotes = [];
    this.notifPollTimer = null;
    this.currentAdminTab = 'overview';
    this.importedQuestions = [];

    this.init();
  }

  init() {
    this.closeAllModals();
    this.bindGlobalEvents();
    this.checkAuthRoute();
  }

  bindGlobalEvents() {
    window.addEventListener('popstate', () => this.handleRoute());
    window.addEventListener('hashchange', () => this.handleRoute());

    // Click backdrop outside modal content to close
    window.addEventListener('click', (e) => {
      if (e.target && e.target.classList && e.target.classList.contains('modal-backdrop')) {
        this.closeModal(e.target.id);
      }
    });

    // Escape key closes modals
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        this.closeAllModals();
      }
    });
  }

  handleRoute() {
    const hash = window.location.hash.replace('#', '');
    if (hash.startsWith('quiz=')) {
      const qid = parseInt(hash.slice(5), 10);
      if (qid > 0) {
        if (this.currentUser) {
          this.switchView('quiz');
          this.startQuiz(qid);
        } else {
          sessionStorage.setItem('studymate_pending_quiz', String(qid));
          this.showAuth('login');
        }
        return;
      }
    }

    const validViews = ['dashboard', 'library', 'assistant', 'quiz', 'flashcards', 'productivity', 'roadmaps', 'settings', 'admin'];
    if (this.currentUser && validViews.includes(hash)) {
      this.switchView(hash);
      return;
    }

    if (!this.currentUser) {
      if (['landing', 'features', 'ai-demo', 'about'].includes(hash)) {
        this.showLanding();
      } else if (hash === 'register') {
        this.showAuth('register');
      } else if (hash === 'forgot') {
        this.showAuth('forgot');
      } else {
        this.showAuth('login');
      }
    }
  }

  checkAuthRoute() {
    const token = window.api.getToken();
    const urlParams = new URLSearchParams(window.location.search);
    const hash = window.location.hash.replace('#', '');

    if (hash.startsWith('quiz=')) {
      const qid = parseInt(hash.slice(5), 10);
      if (qid > 0) {
        sessionStorage.setItem('studymate_pending_quiz', String(qid));
      }
    }

    if (token) {
      // Validate session with /api/v1/auth/me
      window.api.get('/api/v1/auth/me')
        .then(res => {
          this.currentUser = res.data.user;
          window.api.setUser(this.currentUser);
          this.showWorkspace();
        })
        .catch(() => {
          this.currentUser = null;
          window.api.setToken(null);
          window.api.setUser(null);
          this.showAuth(hash === 'register' || urlParams.get('action') === 'register' ? 'register' : 'login');
        });
    } else if (['landing', 'features', 'ai-demo', 'about'].includes(hash) || urlParams.get('page') === 'landing') {
      this.showLanding();
    } else if (hash === 'register' || urlParams.get('action') === 'register') {
      this.showAuth('register');
    } else if (hash === 'forgot') {
      this.showAuth('forgot');
    } else {
      this.showAuth('login');
    }
  }

  onUnauthorized() {
    this.currentUser = null;
    this.toast('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', 'error');
    this.showAuth('login');
  }

  // ----------------------------------------------------------------------------
  // View Switcher (Auth vs Landing vs Workspace)
  // ----------------------------------------------------------------------------
  showAuth(tabName = 'login') {
    this.closeAllModals();
    const authView = document.getElementById('auth-view');
    const landingView = document.getElementById('landing-view');
    const workspaceView = document.getElementById('workspace-view');

    if (authView) authView.style.display = 'grid';
    if (landingView) landingView.style.display = 'none';
    if (workspaceView) workspaceView.style.display = 'none';

    this.switchAuthTab(tabName);
  }

  showLanding() {
    this.closeAllModals();
    const authView = document.getElementById('auth-view');
    const landingView = document.getElementById('landing-view');
    const workspaceView = document.getElementById('workspace-view');

    if (authView) authView.style.display = 'none';
    if (landingView) landingView.style.display = 'block';
    if (workspaceView) workspaceView.style.display = 'none';
  }

  showWorkspace() {
    this.closeAllModals();
    const authView = document.getElementById('auth-view');
    const landingView = document.getElementById('landing-view');
    const workspaceView = document.getElementById('workspace-view');

    if (authView) authView.style.display = 'none';
    if (landingView) landingView.style.display = 'none';
    if (workspaceView) workspaceView.style.display = 'flex';
    
    // Clean any residual login query params (?action=login#login) and set hash to currentView
    const validViews = ['dashboard', 'library', 'assistant', 'quiz', 'flashcards', 'productivity', 'roadmaps', 'settings', 'admin'];
    const hash = window.location.hash.replace('#', '');
    const pendingQuizId = parseInt(sessionStorage.getItem('studymate_pending_quiz') || '0', 10);
    const targetView = pendingQuizId > 0
      ? 'quiz'
      : (validViews.includes(hash) ? hash : (validViews.includes(this.currentView) ? this.currentView : 'dashboard'));
    
    if (window.location.search || ['login', 'register', 'forgot', 'landing', ''].includes(hash)) {
      try {
        window.history.replaceState({}, document.title, window.location.pathname + '#' + targetView);
      } catch (_) {
        window.location.hash = '#' + targetView;
      }
    }

    this.renderUserProfileHeader();
    this.ensureTaxonomyLoaded();
    this.switchView(targetView);
    this.loadUnreadNotifications();
    this.startNotificationPolling();

    if (pendingQuizId > 0) {
      sessionStorage.removeItem('studymate_pending_quiz');
      setTimeout(() => this.startQuiz(pendingQuizId), 150);
    }
  }

  renderUserProfileHeader() {
    if (!this.currentUser) return;
    const nameEl = document.getElementById('user-display-name');
    const roleBadgeEl = document.getElementById('user-role-badge');
    const adminNavItem = document.getElementById('nav-item-admin');

    if (nameEl) nameEl.textContent = this.currentUser.full_name;
    if (roleBadgeEl) {
      roleBadgeEl.textContent = this.currentUser.role_code === 'admin' ? 'Quản trị viên' : 'Sinh viên';
      roleBadgeEl.className = this.currentUser.role_code === 'admin' ? 'badge badge-black' : 'badge';
    }

    if (adminNavItem) {
      adminNavItem.style.display = this.currentUser.role_code === 'admin' ? 'flex' : 'none';
    }
  }

  switchView(viewName) {
    if (!window.api.getToken()) {
      this.showAuth('login');
      return;
    }
    const validViews = ['dashboard', 'library', 'assistant', 'quiz', 'flashcards', 'productivity', 'roadmaps', 'settings', 'admin'];
    if (!validViews.includes(viewName)) {
      viewName = 'dashboard';
    }

    this.currentView = viewName;
    localStorage.setItem('studymate_current_view', viewName);

    if (window.location.hash !== '#' + viewName) {
      try {
        window.history.replaceState({}, document.title, window.location.pathname + '#' + viewName);
      } catch (_) {
        window.location.hash = '#' + viewName;
      }
    }

    document.querySelectorAll('.nav-item').forEach(el => {
      el.classList.toggle('active', el.dataset.view === viewName);
    });

    const titleEl = document.getElementById('current-view-title');
    const titles = {
      dashboard: 'Không gian học tập cá nhân',
      library: 'Thư viện Tri thức & Giáo trình',
      assistant: 'Trợ lý Học tập AI (RAG Assistant)',
      quiz: 'Trắc nghiệm Đánh giá Năng lực',
      flashcards: 'Flashcards Ôn tập Ngắt quãng (SM-2)',
      productivity: 'Kế hoạch Học tập & Pomodoro',
      roadmaps: 'Mục tiêu & Lộ trình Cá nhân hóa',
      settings: 'Cài đặt Tài khoản & Tích hợp',
      admin: 'Cổng Quản trị Hệ thống',
    };
    if (titleEl) titleEl.textContent = titles[viewName] || 'StudyMate AI';

    // Hide all view panels
    document.querySelectorAll('.view-panel').forEach(p => p.style.display = 'none');
    const targetPanel = document.getElementById(`panel-${viewName}`);
    if (targetPanel) targetPanel.style.display = 'block';

    // Trigger view loader
    switch (viewName) {
      case 'dashboard': this.loadDashboard(); break;
      case 'library': this.loadLibrary(); break;
      case 'assistant': this.loadAssistant(); break;
      case 'quiz': this.loadQuizList(); break;
      case 'flashcards': this.loadFlashcards(); break;
      case 'productivity': this.loadProductivity(); break;
      case 'roadmaps': this.loadRoadmaps(); break;
      case 'settings': this.loadSettings(); break;
      case 'admin': this.loadAdminPortal(); break;
    }
  }

  // ----------------------------------------------------------------------------
  // UI Toast & Modal Helpers
  // ----------------------------------------------------------------------------
  toast(message, type = 'info') {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast ${type === 'error' ? 'toast-error' : ''}`;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => {
      toast.remove();
    }, 4000);
  }

  showModal(id) {
    if (id === 'login-modal') {
      this.showAuth('login');
      return;
    }
    if (id === 'register-modal') {
      this.showAuth('register');
      return;
    }
    this.closeAllModals();
    const modal = document.getElementById(id);
    if (modal) {
      modal.style.display = 'flex';
      modal.classList.add('active');
    }

    const taxonomyModals = ['upload-doc-modal', 'gen-quiz-modal', 'import-quiz-modal', 'new-fc-set-modal', 'new-task-modal', 'new-note-modal', 'new-goal-modal'];
    if (taxonomyModals.includes(id)) {
      this.ensureTaxonomyLoaded();
    }
    const docModals = ['new-chat-modal', 'gen-quiz-modal', 'import-quiz-modal', 'gen-fc-doc-modal', 'new-note-modal'];
    if (docModals.includes(id)) {
      this.loadAccessibleDocumentSelects();
    }
    if (id === 'gen-quiz-modal') {
      this.toggleQuizDocPicker();
    }
  }

  closeModal(id) {
    if (id) {
      const modal = document.getElementById(id);
      if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('active');
      }
    } else {
      this.closeAllModals();
    }
  }

  closeAllModals() {
    document.querySelectorAll('.modal-backdrop').forEach(m => {
      m.style.display = 'none';
      m.classList.remove('active');
    });
  }

  // ----------------------------------------------------------------------------
  // AI Demo Widget (Landing Page)
  // ----------------------------------------------------------------------------
  sendAiDemo() {
    const input = document.getElementById('ai-demo-input');
    const output = document.getElementById('ai-demo-output');
    const quotaEl = document.getElementById('ai-demo-quota');
    const question = input.value.trim();

    if (!question) {
      this.toast('Vui lòng nhập câu hỏi để thử nghiệm.', 'error');
      return;
    }

    output.innerHTML = '<span class="text-muted">StudyMate AI đang tổng hợp kiến thức...</span>';

    window.api.post('/api/v1/public/ai-demo', { question })
      .then(res => {
        output.textContent = res.data.answer;
        if (quotaEl) quotaEl.textContent = `Còn lại ${res.data.queries_left}/${res.data.queries_limit} lượt hôm nay`;
        input.value = '';
      })
      .catch(err => {
        output.innerHTML = `<span style="color:var(--danger-color);">${err.message}</span>`;
        this.toast(err.message, 'error');
      });
  }

  // ----------------------------------------------------------------------------
  // Auth Handlers (Login / Register / Forgot Password / Logout)
  // ----------------------------------------------------------------------------
  switchAuthTab(tabName = 'login') {
    const validTabs = ['login', 'register', 'forgot'];
    const tab = validTabs.includes(tabName) ? tabName : 'login';

    const tabsBar = document.getElementById('auth-tabs-bar');
    const loginSection = document.getElementById('auth-tab-login');
    const registerSection = document.getElementById('auth-tab-register');
    const forgotSection = document.getElementById('auth-tab-forgot');
    const btnLogin = document.getElementById('tab-btn-login');
    const btnRegister = document.getElementById('tab-btn-register');

    if (tabsBar) tabsBar.style.display = tab === 'forgot' ? 'none' : 'grid';
    if (loginSection) loginSection.style.display = tab === 'login' ? 'block' : 'none';
    if (registerSection) registerSection.style.display = tab === 'register' ? 'block' : 'none';
    if (forgotSection) forgotSection.style.display = tab === 'forgot' ? 'block' : 'none';

    if (btnLogin) btnLogin.classList.toggle('active', tab === 'login');
    if (btnRegister) btnRegister.classList.toggle('active', tab === 'register');

    this.hideAuthAlert('login-error-box');
    this.hideAuthAlert('register-error-box');
    this.hideAuthAlert('forgot-feedback-box');

    if (!this.currentUser) {
      try {
        window.history.replaceState({}, document.title, window.location.pathname + '#' + tab);
      } catch (_) {
        window.location.hash = '#' + tab;
      }
    }
  }

  togglePasswordVisibility(inputId, btnEl) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    if (btnEl) {
      btnEl.innerHTML = isHidden
        ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>'
        : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
    }
  }

  updatePasswordStrength() {
    const pwd = document.getElementById('reg-password')?.value || '';
    const bars = document.querySelectorAll('#reg-strength-bars .strength-bar');
    const label = document.getElementById('reg-strength-label');
    if (!bars.length || !label) return;

    let score = 0;
    if (pwd.length >= 8) score++;
    if (/[A-Z]/.test(pwd) && /[a-z]/.test(pwd)) score++;
    if (/\d/.test(pwd)) score++;
    if (/[^A-Za-z0-9]/.test(pwd) || pwd.length >= 12) score++;

    if (pwd.length > 0 && pwd.length < 8) {
      score = 1;
    }

    const labels = ['Chưa nhập', 'Yếu (cần >= 8 ký tự)', 'Trung bình', 'Khá tốt', 'Mạnh'];
    bars.forEach((bar, idx) => {
      bar.className = 'strength-bar';
      if (pwd.length > 0 && idx < score) {
        bar.classList.add(`lvl-${score}`);
      }
    });
    label.textContent = pwd.length === 0 ? labels[0] : labels[score];
  }

  updateConfirmMatch() {
    const pwd = document.getElementById('reg-password')?.value || '';
    const confirm = document.getElementById('reg-confirm')?.value || '';
    const hint = document.getElementById('reg-match-hint');
    if (!hint) return;

    if (!confirm) {
      hint.textContent = '';
      return;
    }
    if (pwd === confirm) {
      hint.style.color = 'var(--success-color)';
      hint.textContent = '✓ Mật khẩu xác nhận khớp';
    } else {
      hint.style.color = 'var(--danger-color)';
      hint.textContent = '✕ Mật khẩu xác nhận chưa khớp';
    }
  }

  fillDemoCredentials(role = 'student') {
    this.switchAuthTab('login');
    const emailEl = document.getElementById('login-email');
    const pwdEl = document.getElementById('login-password');
    if (emailEl) {
      emailEl.value = role === 'admin' ? 'admin@studymate.ai' : 'student@studymate.ai';
    }
    if (pwdEl) {
      pwdEl.value = 'StudyMate@2026';
    }
    this.toast(`Đã điền thông tin tài khoản ${role === 'admin' ? 'Quản trị viên' : 'Sinh viên'}.`, 'info');
  }

  showAuthAlert(boxId, message, type = 'error') {
    const box = document.getElementById(boxId);
    if (!box) return;
    box.className = `auth-alert ${type} show`;
    box.textContent = message;
  }

  hideAuthAlert(boxId) {
    const box = document.getElementById(boxId);
    if (!box) return;
    box.className = 'auth-alert';
    box.textContent = '';
  }

  setButtonLoading(btnId, isLoading, loadingText, defaultText) {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    btn.disabled = isLoading;
    btn.textContent = isLoading ? loadingText : defaultText;
  }

  handleLogin(event) {
    event.preventDefault();
    this.hideAuthAlert('login-error-box');

    const email = document.getElementById('login-email').value.trim();
    const password = document.getElementById('login-password').value;

    this.setButtonLoading('login-submit-btn', true, 'Đang xác thực...', 'Đăng nhập vào Workspace →');

    window.api.post('/api/v1/auth/login', { email, password })
      .then(res => {
        window.api.setToken(res.data.token);
        window.api.setUser(res.data.user);
        this.currentUser = res.data.user;
        this.toast('Đăng nhập thành công!', 'success');
        this.showWorkspace();
      })
      .catch(err => {
        this.showAuthAlert('login-error-box', err.message, 'error');
        this.toast(err.message, 'error');
      })
      .finally(() => {
        this.setButtonLoading('login-submit-btn', false, 'Đang xác thực...', 'Đăng nhập vào Workspace →');
      });
  }

  handleRegister(event) {
    event.preventDefault();
    this.hideAuthAlert('register-error-box');

    const fullName = document.getElementById('reg-name').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const password = document.getElementById('reg-password').value;
    const confirm = document.getElementById('reg-confirm').value;

    if (password.length < 8) {
      const msg = 'Mật khẩu phải có ít nhất 8 ký tự.';
      this.showAuthAlert('register-error-box', msg, 'error');
      this.toast(msg, 'error');
      return;
    }

    if (password !== confirm) {
      const msg = 'Mật khẩu xác nhận không khớp.';
      this.showAuthAlert('register-error-box', msg, 'error');
      this.toast(msg, 'error');
      return;
    }

    this.setButtonLoading('register-submit-btn', true, 'Đang khởi tạo Workspace...', 'Tạo tài khoản miễn phí →');

    window.api.post('/api/v1/auth/register', {
      full_name: fullName,
      email,
      password,
      confirm_password: confirm
    })
      .then(res => {
        window.api.setToken(res.data.token);
        window.api.setUser(res.data.user);
        this.currentUser = res.data.user;
        this.toast('Đăng ký tài khoản thành công! Chào mừng bạn.', 'success');
        this.showWorkspace();
      })
      .catch(err => {
        let msg = err.message;
        if (err.errors && typeof err.errors === 'object') {
          const firstErr = Object.values(err.errors)[0];
          if (firstErr) msg = Array.isArray(firstErr) ? firstErr[0] : firstErr;
        }
        this.showAuthAlert('register-error-box', msg, 'error');
        this.toast(msg, 'error');
      })
      .finally(() => {
        this.setButtonLoading('register-submit-btn', false, 'Đang khởi tạo Workspace...', 'Tạo tài khoản miễn phí →');
      });
  }

  handleForgotPassword(event) {
    event.preventDefault();
    this.hideAuthAlert('forgot-feedback-box');
    const email = document.getElementById('forgot-email').value.trim();

    this.setButtonLoading('forgot-submit-btn', true, 'Đang tạo mã khôi phục...', 'Tạo mã khôi phục mật khẩu');

    window.api.post('/api/v1/auth/forgot-password', { email })
      .then(res => {
        const resetForm = document.getElementById('forgot-reset-form');
        const tokenInput = document.getElementById('reset-token');
        if (resetForm) resetForm.style.display = 'block';

        if (res.data && res.data.reset_token && tokenInput) {
          tokenInput.value = res.data.reset_token;
          this.showAuthAlert(
            'forgot-feedback-box',
            'Mã khôi phục đã được tạo và tự điền sẵn (Chế độ Local Debug). Vui lòng nhập mật khẩu mới bên dưới.',
            'success'
          );
        } else {
          this.showAuthAlert(
            'forgot-feedback-box',
            res.message || 'Nếu email tồn tại, mã khôi phục đã được khởi tạo.',
            'info'
          );
        }
      })
      .catch(err => {
        this.showAuthAlert('forgot-feedback-box', err.message, 'error');
      })
      .finally(() => {
        this.setButtonLoading('forgot-submit-btn', false, 'Đang tạo mã khôi phục...', 'Tạo mã khôi phục mật khẩu');
      });
  }

  handleResetPassword(event) {
    event.preventDefault();
    this.hideAuthAlert('forgot-feedback-box');

    const token = document.getElementById('reset-token').value.trim();
    const password = document.getElementById('reset-password').value;
    const confirm = document.getElementById('reset-confirm').value;

    if (password.length < 8) {
      this.showAuthAlert('forgot-feedback-box', 'Mật khẩu mới phải có ít nhất 8 ký tự.', 'error');
      return;
    }
    if (password !== confirm) {
      this.showAuthAlert('forgot-feedback-box', 'Mật khẩu mới xác nhận không khớp.', 'error');
      return;
    }

    this.setButtonLoading('reset-submit-btn', true, 'Đang cập nhật...', 'Cập nhật mật khẩu mới →');

    window.api.post('/api/v1/auth/reset-password', {
      token,
      password,
      confirm_password: confirm
    })
      .then(res => {
        const email = document.getElementById('forgot-email').value.trim();
        this.toast(res.message || 'Đặt lại mật khẩu thành công!', 'success');
        this.switchAuthTab('login');
        if (email) document.getElementById('login-email').value = email;
        this.showAuthAlert('login-error-box', 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập bằng mật khẩu mới.', 'success');
      })
      .catch(err => {
        this.showAuthAlert('forgot-feedback-box', err.message, 'error');
      })
      .finally(() => {
        this.setButtonLoading('reset-submit-btn', false, 'Đang cập nhật...', 'Cập nhật mật khẩu mới →');
      });
  }

  handleLogout() {
    if (this.notifPollTimer) {
      clearInterval(this.notifPollTimer);
      this.notifPollTimer = null;
    }
    this.pausePomodoro();
    this.taxonomyTree = null;
    this.accessibleDocs = [];
    this.activeConversationId = null;

    window.api.post('/api/v1/auth/logout')
      .finally(() => {
        window.api.setToken(null);
        window.api.setUser(null);
        this.currentUser = null;
        localStorage.removeItem('studymate_current_view');
        this.toast('Đã đăng xuất.', 'info');
        this.showAuth('login');
      });
  }

  // ----------------------------------------------------------------------------
  // Shared Taxonomy & Notification Sync Helpers
  // ----------------------------------------------------------------------------
  ensureTaxonomyLoaded(forceRefresh = false) {
    if (this.taxonomyTree && !forceRefresh) {
      this.populateTaxonomySelects(this.taxonomyTree);
      return Promise.resolve(this.taxonomyTree);
    }
    return this.loadTaxonomy(false);
  }

  loadTaxonomy(includeInactive = false) {
    const query = includeInactive ? { include_inactive: 1 } : {};
    return window.api.get('/api/v1/taxonomy/tree', query)
      .then(res => {
        if (!includeInactive || !this.taxonomyTree) {
          const activeMajors = (res.data.majors || []).filter(m => Number(m.is_active) !== 0);
          const activeCourses = (res.data.courses || []).filter(c => Number(c.is_active) !== 0);
          this.taxonomyTree = includeInactive
            ? { majors: activeMajors, courses: activeCourses }
            : res.data;
        }
        this.populateTaxonomySelects(this.taxonomyTree);
        return res.data;
      })
      .catch(() => null);
  }

  fillSelectOptions(selectId, items, placeholderText, labelFormatter) {
    const el = document.getElementById(selectId);
    if (!el) return;
    const prevValue = el.value;
    const firstOption = placeholderText !== null
      ? `<option value="">${escapeHtml(placeholderText)}</option>`
      : '';
    const body = (items || [])
      .map(item => `<option value="${item.id}">${escapeHtml(labelFormatter(item))}</option>`)
      .join('');
    el.innerHTML = firstOption + body;
    if (prevValue && Array.from(el.options).some(opt => opt.value === prevValue)) {
      el.value = prevValue;
    }
  }

  populateTaxonomySelects(tree) {
    if (!tree) return;
    const majors = tree.majors || [];
    const courses = tree.courses || [];

    this.fillSelectOptions('profile-major', majors, '-- Chọn chuyên ngành --', m => `${m.code} - ${m.name}`);
    this.fillSelectOptions('admin-ann-major', majors, 'Toàn bộ sinh viên đang hoạt động', m => `Ngành ${m.code} - ${m.name}`);

    const courseLabel = c => `${c.code} - ${c.name}`;
    this.fillSelectOptions('lib-course-filter', courses, '-- Tất cả môn học --', courseLabel);
    this.fillSelectOptions('upload-course-select', courses, '-- Chọn môn học --', courseLabel);
    this.fillSelectOptions('gen-quiz-course', courses, '-- Tùy chọn môn học --', courseLabel);
    this.fillSelectOptions('import-quiz-course', courses, '-- Tự do / Đa ngành --', courseLabel);
    this.fillSelectOptions('fc-set-course', courses, '-- Chọn môn học --', courseLabel);
    this.fillSelectOptions('task-course', courses, '-- Chung / Tự chọn --', courseLabel);
    this.fillSelectOptions('note-course', courses, '-- Không gắn môn --', courseLabel);
    this.fillSelectOptions('goal-course', courses, '-- Chọn môn học --', courseLabel);
    this.fillSelectOptions('admin-quiz-course', courses, '-- Chọn môn học --', courseLabel);

    this.onCourseSelectChange('upload-course-select', 'upload-chapter-select');
  }

  onCourseSelectChange(courseSelectId, chapterSelectId) {
    const courseEl = document.getElementById(courseSelectId);
    const chapterEl = document.getElementById(chapterSelectId);
    if (!courseEl || !chapterEl) return;

    const courseId = parseInt(courseEl.value || '0', 10);
    const course = (this.taxonomyTree?.courses || []).find(c => Number(c.id) === courseId);
    const chapters = course ? (course.chapters || []) : [];

    this.fillSelectOptions(
      chapterSelectId,
      chapters,
      '-- Chọn chương --',
      ch => `Chương ${ch.chapter_number}: ${ch.title}`
    );
  }

  startNotificationPolling() {
    if (this.notifPollTimer) clearInterval(this.notifPollTimer);
    this.notifPollTimer = setInterval(() => {
      if (window.api.getToken()) {
        this.loadUnreadNotifications();
      }
    }, 30000);
  }

  // ----------------------------------------------------------------------------
  // Dashboard Panel
  // ----------------------------------------------------------------------------
  loadDashboard() {
    window.api.get('/api/v1/analytics/overview')
      .then(res => {
        const d = res.data;
        document.getElementById('stat-study-hours').textContent = `${d.total_study_hours}h`;
        document.getElementById('stat-quiz-score').textContent = `${d.quiz_stats.avg_score}%`;
        document.getElementById('stat-tasks-pending').textContent = d.task_stats.pending;
        document.getElementById('stat-tasks-total').textContent = d.task_stats.total;

        // Render weak topics badges
        const weakList = document.getElementById('dashboard-weak-topics');
        if (weakList) {
          if (d.weak_topics && d.weak_topics.length > 0) {
            weakList.innerHTML = d.weak_topics.map(t => `<span class="badge badge-danger">${escapeHtml(t.topic)} (${t.accuracy}%)</span>`).join(' ');
          } else {
            weakList.innerHTML = '<span class="text-muted" style="font-size:0.85rem;">Chưa phát hiện điểm yếu nào. Bạn đang học rất tốt!</span>';
          }
        }

        // Render chart bars (Monochrome)
        const chartEl = document.getElementById('dashboard-study-chart');
        if (chartEl && d.daily_study) {
          const maxMin = Math.max(...d.daily_study.map(s => s.minutes), 60);
          chartEl.innerHTML = d.daily_study.map(s => {
            const heightPct = Math.round((s.minutes / maxMin) * 100);
            return `
              <div style="display:flex; flex-direction:column; align-items:center; flex:1; gap:0.25rem;">
                <div style="font-size:0.7rem; font-weight:600;">${s.minutes}m</div>
                <div style="height:100px; width:100%; max-width:32px; background:var(--bg-tertiary); border:1px solid var(--border-color); display:flex; align-items:flex-end;">
                  <div style="height:${heightPct}%; width:100%; background:var(--accent-black);"></div>
                </div>
                <div style="font-size:0.75rem; color:var(--text-muted);">${s.study_date.slice(5)}</div>
              </div>
            `;
          }).join('');
        }

        // Render Action Center
        const fcBadge = document.getElementById('dash-due-fc-badge');
        const dueCount = Number(d.due_flashcards_count || 0);
        if (fcBadge) {
          fcBadge.textContent = `${dueCount} thẻ cần ôn`;
          fcBadge.className = dueCount > 0 ? 'badge badge-danger' : 'badge badge-black';
        }

        const actionCenter = document.getElementById('dashboard-action-center');
        if (actionCenter) {
          const items = [];
          if (dueCount > 0) {
            items.push(`
              <div style="display:flex; justify-content:space-between; align-items:center; padding:0.55rem 0; border-bottom:1px solid var(--border-color);">
                <div><strong>${dueCount} thẻ Flashcard</strong> đã đến hạn ôn tập SM-2 hôm nay</div>
                <button class="btn btn-primary btn-sm" onclick="app.switchView('flashcards')">Ôn ngay →</button>
              </div>
            `);
          }
          if (Number(d.rejected_docs_count || 0) > 0) {
            items.push(`
              <div style="display:flex; justify-content:space-between; align-items:center; padding:0.55rem 0; border-bottom:1px solid var(--border-color);">
                <div style="color:var(--danger-color);"><strong>${d.rejected_docs_count} tài liệu đề xuất</strong> cần chỉnh sửa & gửi duyệt lại</div>
                <button class="btn btn-outline btn-sm" onclick="app.switchView('library')">Kiểm tra</button>
              </div>
            `);
          }
          if (d.upcoming_tasks && d.upcoming_tasks.length > 0) {
            d.upcoming_tasks.forEach(task => {
              const prioClass = task.priority === 'urgent' ? 'badge-danger' : (task.priority === 'high' ? 'badge-warning' : '');
              items.push(`
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.5rem 0; border-bottom:1px solid var(--border-color); gap:0.5rem;">
                  <div style="min-width:0;">
                    <div style="font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                      ${task.course_code ? `<span class="badge" style="margin-right:0.25rem;">${escapeHtml(task.course_code)}</span>` : ''}${escapeHtml(task.title)}
                    </div>
                    <div style="font-size:0.75rem; color:var(--text-muted);">
                      <span class="badge ${prioClass}">${escapeHtml(task.priority)}</span>
                      ${task.due_date ? ` • Hạn: ${task.due_date.slice(0, 16)}` : ''}
                    </div>
                  </div>
                  <button class="btn btn-secondary btn-sm" onclick="app.switchView('productivity')">Thực hiện</button>
                </div>
              `);
            });
          }
          actionCenter.innerHTML = items.length > 0
            ? items.join('')
            : '<div class="text-muted" style="padding:0.75rem 0;">Tuyệt vời! Bạn không có thẻ hay nhiệm vụ tồn đọng nào hôm nay.</div>';
        }

        // Render Admin/Faculty Announcements
        const annBox = document.getElementById('dashboard-announcements');
        if (annBox) {
          const anns = d.latest_announcements || [];
          if (anns.length === 0) {
            annBox.innerHTML = '<div class="text-muted" style="padding:0.75rem 0;">Chưa có thông báo hệ thống mới từ Quản trị viên.</div>';
          } else {
            annBox.innerHTML = anns.map(a => `
              <div style="padding:0.55rem 0; border-bottom:1px solid var(--border-color);">
                <div style="display:flex; justify-content:space-between; gap:0.5rem;">
                  <strong style="font-size:0.86rem;">${escapeHtml(a.title)}</strong>
                  <span style="font-size:0.72rem; color:var(--text-muted); white-space:nowrap;">${(a.created_at || '').slice(0, 10)}</span>
                </div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:0.2rem;">${escapeHtml(a.message)}</div>
              </div>
            `).join('');
          }
        }
      })
      .catch(err => console.error(err));
  }

  // ----------------------------------------------------------------------------
  // Knowledge Library Panel
  // ----------------------------------------------------------------------------
  loadLibrary(scope = this.libraryScope || 'personal') {
    this.libraryScope = scope === 'public' ? 'public' : 'personal';

    const btnPersonal = document.getElementById('lib-btn-personal');
    const btnPublic = document.getElementById('lib-btn-public');
    if (btnPersonal) btnPersonal.className = `btn btn-sm ${this.libraryScope === 'personal' ? 'btn-primary' : 'btn-outline'}`;
    if (btnPublic) btnPublic.className = `btn btn-sm ${this.libraryScope === 'public' ? 'btn-primary' : 'btn-outline'}`;

    this.ensureTaxonomyLoaded();

    const listEl = document.getElementById('library-doc-list');
    listEl.innerHTML = '<tr><td colspan="6" class="text-muted" style="text-align:center;">Đang tải danh sách tài liệu...</td></tr>';

    const params = { scope: this.libraryScope };
    const courseFilter = document.getElementById('lib-course-filter')?.value;
    const searchVal = document.getElementById('lib-search-input')?.value.trim();
    if (courseFilter) params.course_id = courseFilter;
    if (searchVal) params.search = searchVal;

    window.api.get('/api/v1/documents', params)
      .then(res => {
        const docs = res.data || [];
        if (docs.length === 0) {
          listEl.innerHTML = `<tr><td colspan="6" class="text-muted" style="text-align:center; padding:2rem;">Không tìm thấy tài liệu nào trong thư viện ${this.libraryScope === 'public' ? 'cộng đồng' : 'cá nhân'}.</td></tr>`;
          return;
        }

        const myId = Number(this.currentUser?.id || 0);
        const isAdmin = this.currentUser?.role_code === 'admin';

        listEl.innerHTML = docs.map(doc => {
          const isOwner = Number(doc.user_id) === myId;
          const visBadge = {
            private: '<span class="badge">Cá nhân</span>',
            public_pending: '<span class="badge badge-warning">Chờ duyệt</span>',
            public_approved: '<span class="badge badge-success">Công khai</span>',
            public_rejected: '<span class="badge badge-danger">Bị từ chối</span>',
          }[doc.visibility] || '<span class="badge">Cá nhân</span>';

          const statusBadge = doc.processing_status === 'completed'
            ? '<span class="badge badge-black">Sẵn sàng AI</span>'
            : '<span class="badge">Đang xử lý</span>';

          const safeTitle = escapeJsString(doc.title);
          const rejectNote = (doc.visibility === 'public_rejected' && doc.rejection_reason)
            ? `<div style="font-size:0.75rem; color:var(--danger-color); margin-top:0.25rem;">Lý do từ chối: ${escapeHtml(doc.rejection_reason)}</div>`
            : '';
          const authorMeta = (!isOwner && doc.author_name) ? ` • Tác giả: ${escapeHtml(doc.author_name)}` : '';
          const courseCell = doc.course_name
            ? `<div style="font-weight:600; font-size:0.82rem;">${doc.course_code ? `[${escapeHtml(doc.course_code)}] ` : ''}${escapeHtml(doc.course_name)}</div>${doc.chapter_title ? `<div style="font-size:0.74rem; color:var(--text-muted);">${escapeHtml(doc.chapter_title)}</div>` : ''}`
            : '<span class="text-muted">-</span>';

          return `
            <tr>
              <td>
                <div style="font-weight:600;">${escapeHtml(doc.title)}</div>
                <div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(doc.file_name)} (${Math.round((doc.file_size_bytes || 0) / 1024)} KB)${authorMeta}</div>
                ${rejectNote}
              </td>
              <td>${courseCell}</td>
              <td class="col-nowrap">${visBadge}</td>
              <td class="col-nowrap">${statusBadge}</td>
              <td class="col-nowrap" style="font-size:0.8rem; color:var(--text-muted);">${(doc.created_at || '').slice(0, 10)}</td>
              <td>
                <div class="table-actions">
                  <button class="btn btn-outline btn-sm" onclick="app.previewDocument(${doc.id})">Xem</button>
                  <button class="btn btn-outline btn-sm" onclick="app.startChatWithDoc(${doc.id}, '${safeTitle}')">Hỏi AI</button>
                  <button class="btn btn-primary btn-sm" onclick="app.openImportQuizFromDoc(${doc.id}, '${safeTitle}')" title="Bóc câu hỏi có sẵn (Câu 1..N A/B/C/D) thành bài thi kiểu Azota">Bóc đề</button>
                  <button class="btn btn-secondary btn-sm" onclick="app.openGenerateQuizModal(${doc.id}, '${safeTitle}')">AI Quiz</button>
                  <button class="btn btn-secondary btn-sm" onclick="app.quickGenerateFlashcards(${doc.id}, '${safeTitle}')">Thẻ</button>
                  ${(doc.processing_status !== 'completed' && (isOwner || isAdmin))
                    ? `<button class="btn btn-secondary btn-sm" onclick="app.reprocessDoc(${doc.id})">Trích xuất lại</button>`
                    : ''}
                  ${(isOwner && (doc.visibility === 'private' || doc.visibility === 'public_rejected'))
                    ? `<button class="btn btn-secondary btn-sm" onclick="app.proposePublicDoc(${doc.id})">${doc.visibility === 'public_rejected' ? 'Gửi duyệt lại' : 'Chia sẻ'}</button>`
                    : ''}
                  ${(isOwner || isAdmin)
                    ? `<button class="btn btn-outline btn-sm" style="color:var(--danger-color);" onclick="app.deleteDoc(${doc.id})">Xóa</button>`
                    : ''}
                </div>
              </td>
            </tr>
          `;
        }).join('');
      })
      .catch(err => {
        listEl.innerHTML = `<tr><td colspan="6" style="color:var(--danger-color);">${escapeHtml(err.message)}</td></tr>`;
      });
  }

  reprocessDoc(docId) {
    this.toast('Đang trích xuất lại nội dung tài liệu...', 'info');
    window.api.post(`/api/v1/documents/${docId}/reprocess`)
      .then(res => {
        this.toast(res.message || 'Đã trích xuất lại thành công!', 'success');
        this.loadLibrary(this.libraryScope);
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  handleUploadDocument(event) {
    event.preventDefault();
    const fileInput = document.getElementById('upload-file-input');
    const titleInput = document.getElementById('upload-title-input');
    const descInput = document.getElementById('upload-desc-input');
    const chapterSelect = document.getElementById('upload-chapter-select');
    const courseSelect = document.getElementById('upload-course-select');
    const publicCheckbox = document.getElementById('upload-public-checkbox');

    if (!fileInput.files || fileInput.files.length === 0) {
      this.toast('Vui lòng chọn một tệp tài liệu.', 'error');
      return;
    }

    const formData = new FormData();
    formData.append('file', fileInput.files[0]);
    if (titleInput.value) formData.append('title', titleInput.value.trim());
    if (descInput.value) formData.append('description', descInput.value.trim());
    if (chapterSelect && chapterSelect.value) formData.append('chapter_id', chapterSelect.value);
    formData.append('propose_public', publicCheckbox.checked ? 'true' : 'false');

    this.toast('Đang tải lên và phân tích tài liệu...', 'info');

    window.api.request('/api/v1/documents', {
      method: 'POST',
      body: formData,
    })
      .then(() => {
        this.closeModal('upload-doc-modal');
        this.toast('Tải lên và xử lý tài liệu AI hoàn tất!', 'success');
        fileInput.value = '';
        titleInput.value = '';
        descInput.value = '';
        if (courseSelect) courseSelect.value = '';
        if (chapterSelect) chapterSelect.innerHTML = '<option value="">-- Chọn chương --</option>';
        if (publicCheckbox) publicCheckbox.checked = false;
        this.accessibleDocs = [];
        this.loadLibrary('personal');
      })
      .catch(err => {
        this.toast(err.message, 'error');
      });
  }

  proposePublicDoc(docId) {
    if (!confirm('Bạn có chắc muốn đề xuất chia sẻ tài liệu này lên Thư viện công khai cho tất cả sinh viên?')) return;
    window.api.post(`/api/v1/documents/${docId}/propose-public`)
      .then(res => {
        this.toast(res.message, 'success');
        this.loadLibrary(this.libraryScope);
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  deleteDoc(docId) {
    if (!confirm('Bạn có chắc muốn xóa tài liệu này khỏi thư viện?')) return;
    window.api.delete(`/api/v1/documents/${docId}`)
      .then(() => {
        this.toast('Đã xóa tài liệu.', 'info');
        this.accessibleDocs = [];
        this.loadLibrary(this.libraryScope);
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  previewDocument(docId, isAdminMode = false) {
    this.showModal('doc-preview-modal');
    const titleEl = document.getElementById('preview-doc-title');
    const metaEl = document.getElementById('preview-doc-meta');
    const alertEl = document.getElementById('preview-doc-alert');
    const descEl = document.getElementById('preview-doc-desc');
    const chunksEl = document.getElementById('preview-doc-chunks');
    const actionsEl = document.getElementById('preview-doc-actions');

    titleEl.textContent = 'Đang tải tài liệu...';
    metaEl.textContent = '';
    alertEl.className = 'auth-alert';
    alertEl.textContent = '';
    descEl.textContent = '';
    chunksEl.innerHTML = '<div class="text-muted">Đang trích xuất nội dung...</div>';

    window.api.get(`/api/v1/documents/${docId}`)
      .then(res => {
        const d = res.data;
        titleEl.textContent = d.title;
        metaEl.textContent = [
          d.author_name ? `Tác giả: ${d.author_name}` : '',
          d.course_name ? `Môn: ${d.course_name}` : '',
          d.chapter_title ? d.chapter_title : '',
          `${d.total_pages || 1} trang`,
          `${Math.round((d.file_size_bytes || 0) / 1024)} KB`,
        ].filter(Boolean).join(' • ');

        if (d.visibility === 'public_rejected' && d.rejection_reason) {
          alertEl.className = 'auth-alert is-error show';
          alertEl.textContent = `Tài liệu từng bị từ chối công khai: ${d.rejection_reason}`;
        } else if (d.visibility === 'public_pending') {
          alertEl.className = 'auth-alert is-info show';
          alertEl.textContent = 'Tài liệu đang chờ Quản trị viên kiểm duyệt công khai.';
        }

        descEl.textContent = d.description || 'Không có mô tả chi tiết.';
        const chunks = d.chunks_preview || [];
        if (chunks.length === 0) {
          chunksEl.innerHTML = '<div class="text-muted">Tài liệu chưa có đoạn văn bản trích xuất (chunk).</div>';
        } else {
          chunksEl.innerHTML = chunks.map(ch => `
            <div class="doc-chunk-item">
              <div style="font-size:0.72rem; font-weight:700; color:var(--text-muted); margin-bottom:0.25rem;">
                Đoạn #${(ch.chunk_index ?? 0) + 1} • Trang ${ch.page_number || 1} (${ch.token_count || 0} tokens)
              </div>
              <div style="font-size:0.84rem; line-height:1.5;">${escapeHtml(ch.snippet)}...</div>
            </div>
          `).join('');
        }

        const safeTitle = escapeJsString(d.title);
        const isAdmin = this.currentUser?.role_code === 'admin';
        let btns = `
          <button type="button" class="btn btn-outline btn-sm" onclick="app.closeModal('doc-preview-modal'); app.startChatWithDoc(${d.id}, '${safeTitle}')">💬 Hỏi AI</button>
          <button type="button" class="btn btn-secondary btn-sm" onclick="app.openGenerateQuizModal(${d.id}, '${safeTitle}')">🎯 Tạo Quiz</button>
          <button type="button" class="btn btn-secondary btn-sm" onclick="app.quickGenerateFlashcards(${d.id}, '${safeTitle}')">⚡ Sinh Flashcards</button>
        `;
        if ((isAdminMode || isAdmin) && d.visibility === 'public_pending') {
          btns += `
            <button type="button" class="btn btn-primary btn-sm" onclick="app.closeModal('doc-preview-modal'); app.adminApproveDoc(${d.id})">✓ Phê duyệt công khai</button>
            <button type="button" class="btn btn-outline btn-sm" style="color:var(--danger-color); border-color:var(--danger-color);" onclick="app.closeModal('doc-preview-modal'); app.adminRejectDoc(${d.id})">✕ Từ chối</button>
          `;
        }
        btns += `<button type="button" class="btn btn-secondary btn-sm" onclick="app.closeModal('doc-preview-modal')">Đóng</button>`;
        actionsEl.innerHTML = btns;
      })
      .catch(err => {
        chunksEl.innerHTML = `<div style="color:var(--danger-color);">${escapeHtml(err.message)}</div>`;
      });
  }

  openGenerateQuizModal(docId, docTitle = '') {
    this.switchView('quiz');
    this.showModal('gen-quiz-modal');
    const typeEl = document.getElementById('gen-quiz-type');
    const titleEl = document.getElementById('gen-quiz-title');
    if (typeEl) typeEl.value = 'document';
    this.toggleQuizDocPicker();
    if (titleEl && docTitle) titleEl.value = `Kiểm tra: ${docTitle}`;
    this.loadAccessibleDocumentSelects().then(() => {
      const docEl = document.getElementById('gen-quiz-doc');
      if (docEl && docId) docEl.value = String(docId);
    });
  }

  quickGenerateFlashcards(docId, docTitle = '') {
    this.switchView('flashcards');
    this.showModal('gen-fc-doc-modal');
    const titleEl = document.getElementById('gen-fc-title');
    if (titleEl && docTitle) titleEl.value = `Flashcards: ${docTitle}`;
    this.loadAccessibleDocumentSelects().then(() => {
      const sel = document.getElementById('gen-fc-doc-select');
      if (sel && docId) sel.value = String(docId);
    });
  }

  // ----------------------------------------------------------------------------
  // AI Assistant Panel
  // ----------------------------------------------------------------------------
  loadAssistant() {
    this.loadConversationList();
    this.loadAccessibleDocumentSelects();
  }

  loadConversationList() {
    const listEl = document.getElementById('assistant-conv-list');
    listEl.innerHTML = '<div style="padding:1rem; font-size:0.85rem;" class="text-muted">Đang tải...</div>';

    window.api.get('/api/v1/chat/conversations')
      .then(res => {
        const convs = res.data;
        if (!convs || convs.length === 0) {
          listEl.innerHTML = '<div style="padding:1rem; font-size:0.85rem;" class="text-muted">Chưa có cuộc trò chuyện nào. Bấm nút phía trên để bắt đầu!</div>';
          return;
        }

        listEl.innerHTML = convs.map(c => `
          <div class="chat-conv-item ${c.id === this.activeConversationId ? 'active' : ''}" 
               style="padding:0.75rem 1rem; border-bottom:1px solid var(--border-color); cursor:pointer; display:flex; justify-content:space-between; align-items:flex-start; gap:0.4rem;" 
               onclick="app.selectConversation(${c.id})">
            <div style="min-width:0; flex:1;">
              <div style="font-weight:600; font-size:0.875rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(c.title)}</div>
              <div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(c.learning_mode)} • ${(c.updated_at || '').slice(5, 16)}</div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" style="padding:0.12rem 0.42rem; font-size:0.72rem; color:var(--danger-color);" onclick="event.stopPropagation(); app.deleteConversation(${c.id})" title="Xóa cuộc trò chuyện">×</button>
          </div>
        `).join('');

        if (this.activeConversationId && convs.some(c => Number(c.id) === Number(this.activeConversationId))) {
          this.selectConversation(this.activeConversationId);
        } else if (convs.length > 0) {
          this.selectConversation(convs[0].id);
        } else {
          this.activeConversationId = null;
        }
      })
      .catch(err => console.error(err));
  }

  deleteConversation(convId) {
    if (!confirm('Xóa cuộc trò chuyện này?')) return;
    window.api.delete(`/api/v1/chat/conversations/${convId}`)
      .then(() => {
        if (Number(this.activeConversationId) === Number(convId)) {
          this.activeConversationId = null;
          const msgBox = document.getElementById('assistant-messages-box');
          if (msgBox) msgBox.innerHTML = '<div class="text-muted" style="text-align:center; padding:3rem;">Chọn hoặc tạo cuộc hội thoại mới để bắt đầu.</div>';
        }
        this.toast('Đã xóa cuộc trò chuyện.', 'info');
        this.loadConversationList();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  loadDocumentSelectForChat() {
    return this.loadAccessibleDocumentSelects();
  }

  loadAccessibleDocumentSelects(forceRefresh = false) {
    if (this.accessibleDocs.length > 0 && !forceRefresh) {
      this.populateDocumentSelectElements(this.accessibleDocs);
      return Promise.resolve(this.accessibleDocs);
    }
    return window.api.get('/api/v1/documents', { scope: 'all' })
      .then(res => {
        this.accessibleDocs = res.data || [];
        this.populateDocumentSelectElements(this.accessibleDocs);
        return this.accessibleDocs;
      })
      .catch(() => []);
  }

  populateDocumentSelectElements(docs) {
    const labelFn = d => `${d.title}${d.visibility === 'public_approved' ? ' (Cộng đồng)' : ''}`;
    this.fillSelectOptions('new-chat-doc-select', docs, '-- Không gắn tài liệu (Hỏi chung) --', labelFn);
    this.fillSelectOptions('gen-quiz-doc', docs, '-- Chọn tài liệu để AI đọc câu hỏi --', labelFn);
    this.fillSelectOptions('import-quiz-doc-select', docs, '-- Chọn tài liệu chứa câu hỏi --', labelFn);
    this.fillSelectOptions('gen-fc-doc-select', docs, '-- Chọn tài liệu --', labelFn);
    this.fillSelectOptions('note-doc', docs, '-- Không gắn tài liệu --', labelFn);
  }

  selectConversation(convId) {
    this.activeConversationId = convId;
    const msgBox = document.getElementById('assistant-messages-box');
    msgBox.innerHTML = '<div class="text-muted" style="text-align:center; padding:2rem;">Đang tải tin nhắn...</div>';

    window.api.get(`/api/v1/chat/conversations/${convId}/messages`)
      .then(res => {
        const { conversation, messages } = res.data;
        document.getElementById('chat-active-title').textContent = conversation.title;
        document.getElementById('chat-active-mode-badge').textContent = conversation.learning_mode.toUpperCase();

        if (!messages || messages.length === 0) {
          msgBox.innerHTML = '<div class="text-muted" style="text-align:center; padding:3rem;">Hãy gửi câu hỏi đầu tiên cho StudyMate AI!</div>';
          return;
        }

        msgBox.innerHTML = messages.map(m => {
          let citationsHtml = '';
          if (m.citations && m.citations.length > 0) {
            citationsHtml = m.citations.map(c => `
              <span class="citation-pill" title="Độ tương đồng: ${c.similarity || 'cao'}">
                📄 ${c.document_title || 'Tài liệu'} — Trang ${c.page_number}
              </span>
            `).join(' ');
          }

          return `
            <div class="chat-bubble ${m.sender_type}">
              <div style="font-size:0.75rem; opacity:0.7; margin-bottom:0.25rem;">${m.sender_type === 'user' ? 'Bạn' : 'StudyMate AI'}</div>
              <div style="white-space:pre-wrap;">${escapeHtml(m.content)}</div>
              ${citationsHtml ? `<div style="margin-top:0.4rem;">${citationsHtml}</div>` : ''}
            </div>
          `;
        }).join('');

        msgBox.scrollTop = msgBox.scrollHeight;
      })
      .catch(err => {
        msgBox.innerHTML = `<div style="color:var(--danger-color); padding:1rem;">${err.message}</div>`;
      });
  }

  sendChatMessage() {
    const input = document.getElementById('chat-message-input');
    const content = input.value.trim();
    if (!content) return;

    if (!this.activeConversationId) {
      this.toast('Vui lòng chọn hoặc tạo cuộc hội thoại mới trước.', 'error');
      return;
    }

    const msgBox = document.getElementById('assistant-messages-box');
    // Optimistic user bubble
    msgBox.innerHTML += `
      <div class="chat-bubble user">
        <div style="font-size:0.75rem; opacity:0.7; margin-bottom:0.25rem;">Bạn</div>
        <div style="white-space:pre-wrap;">${escapeHtml(content)}</div>
      </div>
      <div class="chat-bubble assistant" id="temp-loading-bubble">
        <div class="text-muted">StudyMate AI đang đối chiếu giáo trình và trả lời...</div>
      </div>
    `;
    msgBox.scrollTop = msgBox.scrollHeight;
    input.value = '';

    window.api.post('/api/v1/chat/messages', {
      conversation_id: this.activeConversationId,
      content,
    })
      .then(res => {
        const loading = document.getElementById('temp-loading-bubble');
        if (loading) loading.remove();

        const m = res.data;
        let citationsHtml = '';
        if (m.citations && m.citations.length > 0) {
          citationsHtml = m.citations.map(c => `
            <span class="citation-pill">
              📄 ${c.document_title || 'Tài liệu'} — Trang ${c.page_number}
            </span>
          `).join(' ');
        }

        msgBox.innerHTML += `
          <div class="chat-bubble assistant">
            <div style="font-size:0.75rem; opacity:0.7; margin-bottom:0.25rem;">StudyMate AI</div>
            <div style="white-space:pre-wrap;">${escapeHtml(m.content)}</div>
            ${citationsHtml ? `<div style="margin-top:0.4rem;">${citationsHtml}</div>` : ''}
          </div>
        `;
        msgBox.scrollTop = msgBox.scrollHeight;
      })
      .catch(err => {
        const loading = document.getElementById('temp-loading-bubble');
        if (loading) loading.remove();
        this.toast(err.message, 'error');
      });
  }

  handleCreateNewChat(event) {
    event.preventDefault();
    const title = document.getElementById('new-chat-title').value.trim();
    const mode = document.getElementById('new-chat-mode').value;
    const docId = document.getElementById('new-chat-doc-select').value;

    window.api.post('/api/v1/chat/conversations', {
      title: title || 'Cuộc trò chuyện mới',
      learning_mode: mode,
      document_id: docId ? parseInt(docId) : null,
    })
      .then(res => {
        this.closeModal('new-chat-modal');
        this.activeConversationId = res.data.id;
        this.toast('Đã tạo cuộc hội thoại mới.', 'success');
        this.loadConversationList();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  startChatWithDoc(docId, docTitle) {
    window.api.post('/api/v1/chat/conversations', {
      title: `Hỏi đáp: ${docTitle}`,
      learning_mode: 'document',
      document_id: docId,
    })
      .then(res => {
        this.activeConversationId = res.data.id;
        this.switchView('assistant');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  // ----------------------------------------------------------------------------
  // Smart Quiz Panel
  // ----------------------------------------------------------------------------
  toggleQuizDocPicker() {
    const typeEl = document.getElementById('gen-quiz-type');
    const wrapEl = document.getElementById('gen-quiz-doc-wrap');
    if (typeEl && wrapEl) {
      wrapEl.style.display = typeEl.value === 'document' ? 'block' : 'none';
    }
  }

  loadQuizList() {
    const listEl = document.getElementById('quiz-table-body');
    listEl.innerHTML = '<tr><td colspan="5" class="text-muted" style="text-align:center;">Đang tải danh sách bài trắc nghiệm...</td></tr>';

    window.api.get('/api/v1/quizzes')
      .then(res => {
        const quizzes = res.data || [];
        if (quizzes.length === 0) {
          listEl.innerHTML = '<tr><td colspan="5" class="text-muted" style="text-align:center; padding:2rem;">Chưa có bài quiz nào. Nhấn "Tạo Quiz mới bằng AI" để bắt đầu!</td></tr>';
          return;
        }

        const myId = Number(this.currentUser?.id || 0);
        const isAdmin = this.currentUser?.role_code === 'admin';

        listEl.innerHTML = quizzes.map(q => {
          const isOfficial = Number(q.is_public) === 1 && q.author_role_code === 'admin';
          const canManage = Number(q.user_id) === myId || isAdmin;
          const officialBadge = isOfficial
            ? '<span class="badge badge-black" style="margin-left:0.35rem;">Chính thức</span>'
            : (Number(q.is_public) === 1 ? '<span class="badge badge-success" style="margin-left:0.35rem;">Công khai</span>' : '');
          const codeBadge = `<span class="badge" style="margin-right:0.35rem; font-family:var(--font-mono);">#${q.id}</span>`;
          const courseBadge = q.course_code ? `<span class="badge" style="margin-right:0.35rem;">${escapeHtml(q.course_code)}</span>` : '';
          return `
            <tr>
              <td>
                <div style="font-weight:600;">${codeBadge}${courseBadge}${escapeHtml(q.title)}${officialBadge}</div>
                <div style="font-size:0.75rem; color:var(--text-muted); margin-top:0.2rem;">${escapeHtml(q.description || '')}</div>
              </td>
              <td class="col-nowrap"><span class="badge">${escapeHtml((q.difficulty_level || 'medium').toUpperCase())}</span></td>
              <td class="col-nowrap">${q.total_questions} câu (${q.duration_minutes} phút)</td>
              <td class="col-nowrap">
                ${q.last_score !== null && q.last_score !== undefined
                  ? `<span class="badge ${parseFloat(q.last_score) >= 80 ? 'badge-success' : 'badge-warning'}">${q.last_score}%</span>`
                  : '<span class="text-muted">Chưa làm</span>'}
              </td>
              <td>
                <div class="table-actions">
                  <button class="btn btn-primary btn-sm" onclick="app.startQuiz(${q.id})">Làm bài</button>
                  ${canManage ? `<button class="btn btn-secondary btn-sm" onclick="app.editQuizQuestions(${q.id})">Sửa đề</button>` : ''}
                  ${(canManage || Number(q.is_public) === 1) ? `<button class="btn btn-outline btn-sm" onclick="app.shareQuizLink(${q.id}, ${Number(q.is_public) === 1}, ${canManage})">Link thi</button>` : ''}
                  ${canManage ? `<button class="btn btn-outline btn-sm" style="color:var(--danger-color);" onclick="app.deleteQuiz(${q.id})">Xóa</button>` : ''}
                </div>
              </td>
            </tr>
          `;
        }).join('');
      })
      .catch(err => {
        listEl.innerHTML = `<tr><td colspan="5" style="color:var(--danger-color);">${escapeHtml(err.message)}</td></tr>`;
      });
  }

  joinQuizByCode() {
    const code = parseInt(document.getElementById('quiz-join-code')?.value || '0', 10);
    if (!code || code <= 0) {
      this.toast('Vui lòng nhập Mã đề thi (#ID) hợp lệ.', 'error');
      return;
    }
    this.startQuiz(code);
  }

  shareQuizLink(quizId, isAlreadyPublic, canManage) {
    const copyUrl = () => {
      const shareUrl = `${window.location.origin}${window.location.pathname}#quiz=${quizId}`;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(shareUrl).catch(() => {});
      }
      this.toast(`Đã sao chép link làm bài (Mã đề #${quizId}): ${shareUrl}`, 'success');
    };

    if (!isAlreadyPublic && canManage) {
      if (!confirm(`Đề #${quizId} đang ở chế độ Riêng tư. Chuyển sang Công khai để chia sẻ link cho người khác cùng thi?`)) return;
      window.api.put(`/api/v1/quizzes/${quizId}`, { is_public: 1 })
        .then(() => {
          this.loadQuizList();
          copyUrl();
        })
        .catch(err => this.toast(err.message, 'error'));
    } else {
      copyUrl();
    }
  }

  openImportQuizModal(reset = true) {
    if (reset) {
      document.getElementById('import-quiz-modal-title').textContent = 'Nhập & Biên tập Đề thi Trắc nghiệm (Kiểu Azota)';
      document.getElementById('import-quiz-edit-id').value = '';
      document.getElementById('import-quiz-doc-id').value = '';
      document.getElementById('import-source-section').style.display = 'block';
      document.getElementById('import-source-mode').value = 'file';
      document.getElementById('import-quiz-file').value = '';
      document.getElementById('import-quiz-raw-text').value = '';
      document.getElementById('import-quiz-title').value = '';
      document.getElementById('import-quiz-course').value = '';
      document.getElementById('import-quiz-duration').value = '30';
      document.getElementById('import-quiz-diff').value = 'medium';
      document.getElementById('import-quiz-public').checked = false;
      document.getElementById('import-batch-keys').value = '';
      this.importedQuestions = [];
      this.toggleImportSourceMode();
      this.renderImportedQuestionsEditor();
    }
    this.showModal('import-quiz-modal');
  }

  openImportQuizFromDoc(docId, docTitle = '') {
    this.switchView('quiz');
    this.openImportQuizModal(true);
    document.getElementById('import-source-mode').value = 'doc';
    this.toggleImportSourceMode();
    if (docTitle) document.getElementById('import-quiz-title').value = docTitle;
    this.loadAccessibleDocumentSelects().then(() => {
      const docSel = document.getElementById('import-quiz-doc-select');
      if (docSel) docSel.value = String(docId);
      this.parseImportedQuiz();
    });
  }

  editQuizQuestions(quizId) {
    this.toast('Đang mở trình chỉnh sửa đề kiểm tra...', 'info');
    window.api.get(`/api/v1/quizzes/${quizId}`, { include_answers: 1 })
      .then(res => {
        const qz = res.data;
        this.openImportQuizModal(true);
        document.getElementById('import-quiz-modal-title').textContent = `Chỉnh sửa Đề thi #${qz.id}: ${qz.title}`;
        document.getElementById('import-quiz-edit-id').value = String(qz.id);
        document.getElementById('import-quiz-doc-id').value = qz.source_document_id ? String(qz.source_document_id) : '';
        document.getElementById('import-source-section').style.display = 'none';
        document.getElementById('import-quiz-title').value = qz.title || '';
        document.getElementById('import-quiz-duration').value = String(qz.duration_minutes || 30);
        document.getElementById('import-quiz-diff').value = qz.difficulty_level || 'medium';
        document.getElementById('import-quiz-public').checked = Number(qz.is_public) === 1;
        this.ensureTaxonomyLoaded().then(() => {
          const cEl = document.getElementById('import-quiz-course');
          if (cEl) cEl.value = qz.course_id ? String(qz.course_id) : '';
        });

        this.importedQuestions = (qz.questions || []).map((q, idx) => ({
          question_order: idx + 1,
          question_text: q.question_text || '',
          options: q.options || [
            { key: 'A', text: '' }, { key: 'B', text: '' }, { key: 'C', text: '' }, { key: 'D', text: '' }
          ],
          correct_option: (q.correct_option || 'A').toUpperCase(),
          explanation: q.explanation || '',
          topic_tag: q.topic_tag || `Câu ${idx + 1}`,
          key_detected: true,
        }));
        this.renderImportedQuestionsEditor();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  toggleImportSourceMode() {
    const mode = document.getElementById('import-source-mode')?.value || 'file';
    document.getElementById('import-src-file-wrap').style.display = mode === 'file' ? 'block' : 'none';
    document.getElementById('import-src-doc-wrap').style.display = mode === 'doc' ? 'block' : 'none';
    document.getElementById('import-src-text-wrap').style.display = mode === 'text' ? 'block' : 'none';
    document.getElementById('import-src-text-spacer').style.display = mode === 'text' ? 'block' : 'none';
  }

  parseImportedQuiz() {
    const mode = document.getElementById('import-source-mode')?.value || 'file';
    let req;

    if (mode === 'file') {
      const fileInp = document.getElementById('import-quiz-file');
      if (!fileInp.files || fileInp.files.length === 0) {
        this.toast('Vui lòng chọn một tệp đề thi (.docx, .pdf, .txt).', 'error');
        return;
      }
      const fd = new FormData();
      fd.append('file', fileInp.files[0]);
      req = window.api.request('/api/v1/quizzes/parse-import', { method: 'POST', body: fd });
    } else if (mode === 'doc') {
      const docId = document.getElementById('import-quiz-doc-select')?.value;
      if (!docId) {
        this.toast('Vui lòng chọn một tài liệu trong Thư viện.', 'error');
        return;
      }
      req = window.api.post('/api/v1/quizzes/parse-import', { document_id: parseInt(docId, 10) });
    } else {
      const rawText = document.getElementById('import-quiz-raw-text')?.value.trim();
      if (!rawText) {
        this.toast('Vui lòng dán nội dung câu hỏi trắc nghiệm.', 'error');
        return;
      }
      req = window.api.post('/api/v1/quizzes/parse-import', { raw_text: rawText });
    }

    this.toast('Đang phân tích và bóc tách câu hỏi...', 'info');
    req.then(res => {
      const d = res.data;
      this.importedQuestions = d.questions || [];
      const titleEl = document.getElementById('import-quiz-title');
      if (titleEl && !titleEl.value.trim() && d.title_suggestion) {
        titleEl.value = d.title_suggestion;
      }
      if (d.source_doc_id) {
        document.getElementById('import-quiz-doc-id').value = String(d.source_doc_id);
      }
      if (d.course_id) {
        const cEl = document.getElementById('import-quiz-course');
        if (cEl) cEl.value = String(d.course_id);
      }
      this.renderImportedQuestionsEditor();
      this.toast(res.message || `Đã bóc được ${this.importedQuestions.length} câu hỏi!`, this.importedQuestions.length > 0 ? 'success' : 'warning');
    })
      .catch(err => this.toast(err.message, 'error'));
  }

  renderImportedQuestionsEditor() {
    const box = document.getElementById('import-questions-editor');
    const statsEl = document.getElementById('import-quiz-stats');
    const total = this.importedQuestions.length;
    const missing = this.importedQuestions.filter(q => !q.key_detected).length;

    if (statsEl) {
      statsEl.textContent = missing > 0
        ? `${total} câu (${missing} câu chưa rõ đáp án)`
        : `${total} câu hỏi`;
      statsEl.className = `badge ${missing > 0 ? 'badge-warning' : 'badge-black'}`;
    }

    if (!box) return;
    if (total === 0) {
      box.innerHTML = '<div class="text-muted" style="text-align:center; padding:1.5rem;">Chưa có câu hỏi nào. Hãy bấm <strong>🔍 Bóc tách Câu hỏi</strong> hoặc <strong>+ Thêm câu hỏi</strong>.</div>';
      return;
    }

    box.innerHTML = this.importedQuestions.map((q, idx) => {
      const opts = q.options || [];
      const badgeHtml = q.key_detected
        ? '<span class="badge badge-success">✓ Đã có đáp án</span>'
        : '<span class="badge badge-warning">⚠ Chọn đáp án đúng</span>';
      return `
        <div class="import-q-card">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.45rem; gap:0.5rem;">
            <div style="display:flex; align-items:center; gap:0.4rem;">
              <strong>Câu ${idx + 1}</strong>
              ${badgeHtml}
            </div>
            <div style="display:flex; align-items:center; gap:0.4rem;">
              <label style="font-size:0.75rem; font-weight:600;">Đáp án đúng:</label>
              <select class="form-control" style="width:70px; padding:0.22rem 0.4rem; font-size:0.8rem;" onchange="app.syncImportedQuestionField(${idx}, 'correct_option', this.value)">
                ${opts.map(o => `<option value="${escapeHtml(o.key)}" ${q.correct_option === o.key ? 'selected' : ''}>${escapeHtml(o.key)}</option>`).join('')}
              </select>
              <button type="button" class="btn btn-outline btn-sm" style="color:var(--danger-color); padding:0.2rem 0.45rem;" onclick="app.removeImportedQuestion(${idx})">Xóa</button>
            </div>
          </div>
          <textarea class="form-control" rows="2" style="font-size:0.84rem;" onchange="app.syncImportedQuestionField(${idx}, 'question_text', this.value)">${escapeHtml(q.question_text)}</textarea>
          <div class="import-q-opts-grid">
            ${opts.map((o, oi) => `
              <div style="display:flex; align-items:center; gap:0.35rem;">
                <strong style="font-size:0.8rem; width:18px;">${escapeHtml(o.key)}.</strong>
                <input type="text" class="form-control" style="padding:0.32rem 0.5rem; font-size:0.8rem;" value="${escapeHtml(o.text)}" onchange="app.syncImportedOptionText(${idx}, ${oi}, this.value)">
              </div>
            `).join('')}
          </div>
          <input type="text" class="form-control" style="margin-top:0.45rem; padding:0.3rem 0.5rem; font-size:0.78rem;" value="${escapeHtml(q.explanation || '')}" placeholder="Giải thích đáp án (tùy chọn)..." onchange="app.syncImportedQuestionField(${idx}, 'explanation', this.value)">
        </div>
      `;
    }).join('');
  }

  syncImportedQuestionField(idx, field, val) {
    if (!this.importedQuestions[idx]) return;
    this.importedQuestions[idx][field] = val;
    if (field === 'correct_option') {
      this.importedQuestions[idx].key_detected = true;
      this.renderImportedQuestionsEditor();
    }
  }

  syncImportedOptionText(idx, optIdx, val) {
    if (!this.importedQuestions[idx] || !this.importedQuestions[idx].options[optIdx]) return;
    this.importedQuestions[idx].options[optIdx].text = val;
  }

  removeImportedQuestion(idx) {
    this.importedQuestions.splice(idx, 1);
    this.renderImportedQuestionsEditor();
  }

  addBlankImportedQuestion() {
    const nextIdx = this.importedQuestions.length + 1;
    this.importedQuestions.push({
      question_order: nextIdx,
      question_text: `Câu hỏi mới #${nextIdx}`,
      options: [
        { key: 'A', text: 'Phương án A' },
        { key: 'B', text: 'Phương án B' },
        { key: 'C', text: 'Phương án C' },
        { key: 'D', text: 'Phương án D' },
      ],
      correct_option: 'A',
      explanation: '',
      topic_tag: `Câu ${nextIdx}`,
      key_detected: true,
    });
    this.renderImportedQuestionsEditor();
  }

  applyBatchAnswerKeys() {
    const raw = (document.getElementById('import-batch-keys')?.value || '').trim();
    if (!raw) {
      this.toast('Hãy dán chuỗi đáp án (VD: 1A 2B 3C hoặc ABCD...).', 'error');
      return;
    }
    if (this.importedQuestions.length === 0) {
      this.toast('Chưa có câu hỏi nào để gán đáp án.', 'error');
      return;
    }

    let updated = 0;
    const numbered = [...raw.matchAll(/(?:Câu\s*)?(\d{1,4})\s*[\.\:\-\)\s]?\s*([ABCD])/gi)];
    if (numbered.length >= 2) {
      numbered.forEach(m => {
        const qIdx = parseInt(m[1], 10) - 1;
        const ans = m[2].toUpperCase();
        if (this.importedQuestions[qIdx]) {
          this.importedQuestions[qIdx].correct_option = ans;
          this.importedQuestions[qIdx].key_detected = true;
          updated++;
        }
      });
    } else {
      // Fallback sequential letters like "ABCDAB..."
      const letters = raw.toUpperCase().replace(/[^ABCD]/g, '').split('');
      letters.forEach((ans, i) => {
        if (this.importedQuestions[i]) {
          this.importedQuestions[i].correct_option = ans;
          this.importedQuestions[i].key_detected = true;
          updated++;
        }
      });
    }

    this.renderImportedQuestionsEditor();
    this.toast(`Đã cập nhật đáp án cho ${updated} câu hỏi!`, updated > 0 ? 'success' : 'warning');
  }

  saveImportedQuiz(event) {
    event.preventDefault();
    if (this.importedQuestions.length === 0) {
      this.toast('Bài kiểm tra phải có ít nhất 1 câu hỏi.', 'error');
      return;
    }

    const editId = document.getElementById('import-quiz-edit-id')?.value.trim();
    const docId = document.getElementById('import-quiz-doc-id')?.value.trim();
    const courseId = document.getElementById('import-quiz-course')?.value;
    const title = document.getElementById('import-quiz-title').value.trim();
    const duration = parseInt(document.getElementById('import-quiz-duration').value || '30', 10);
    const diff = document.getElementById('import-quiz-diff').value || 'medium';
    const isPublic = document.getElementById('import-quiz-public').checked ? 1 : 0;

    const payload = {
      title,
      course_id: courseId ? parseInt(courseId, 10) : null,
      source_document_id: docId ? parseInt(docId, 10) : null,
      duration_minutes: duration,
      difficulty_level: diff,
      is_public: isPublic,
      questions: this.importedQuestions,
    };

    const req = editId
      ? window.api.put(`/api/v1/quizzes/${editId}`, payload)
      : window.api.post('/api/v1/quizzes/import-save', payload);

    req.then(res => {
      this.closeModal('import-quiz-modal');
      this.toast(res.message || 'Đã lưu bài kiểm tra thành công!', 'success');
      this.loadQuizList();
    })
      .catch(err => this.toast(err.message, 'error'));
  }

  deleteQuiz(quizId) {
    if (!confirm('Bạn có chắc muốn xóa bài kiểm tra này?')) return;
    window.api.delete(`/api/v1/quizzes/${quizId}`)
      .then(() => {
        this.toast('Đã xóa bài trắc nghiệm.', 'info');
        this.loadQuizList();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  openQuizHistoryModal() {
    this.showModal('quiz-history-modal');
    const tbody = document.getElementById('quiz-history-tbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-muted" style="text-align:center;">Đang tải lịch sử...</td></tr>';

    window.api.get('/api/v1/quizzes/history/list')
      .then(res => {
        const rows = res.data || [];
        if (!tbody) return;
        if (rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="5" class="text-muted" style="text-align:center;">Bạn chưa nộp bài trắc nghiệm nào.</td></tr>';
          return;
        }
        tbody.innerHTML = rows.map(r => `
          <tr>
            <td><strong>${escapeHtml(r.quiz_title)}</strong></td>
            <td><span class="badge ${parseFloat(r.score) >= 80 ? 'badge-success' : (parseFloat(r.score) >= 50 ? 'badge-warning' : 'badge-danger')}">${r.score}%</span></td>
            <td>${r.total_correct}/${r.total_questions}</td>
            <td>${Math.round((r.time_spent_seconds || 0) / 60)} phút</td>
            <td style="font-size:0.78rem; color:var(--text-muted);">${(r.completed_at || '').slice(0, 16)}</td>
          </tr>
        `).join('');
      })
      .catch(err => {
        if (tbody) tbody.innerHTML = `<tr><td colspan="5" style="color:var(--danger-color);">${escapeHtml(err.message)}</td></tr>`;
      });
  }

  handleGenerateQuiz(event) {
    event.preventDefault();
    const title = document.getElementById('gen-quiz-title').value.trim();
    const type = document.getElementById('gen-quiz-type').value;
    const courseId = document.getElementById('gen-quiz-course')?.value;
    const docId = document.getElementById('gen-quiz-doc')?.value;
    const total = parseInt(document.getElementById('gen-quiz-count').value, 10);
    const diff = document.getElementById('gen-quiz-diff').value;
    const duration = parseInt(document.getElementById('gen-quiz-duration').value, 10);

    if (type === 'document' && !docId) {
      this.toast('Vui lòng chọn một tài liệu nguồn (hoặc đổi sang "Sinh theo Chủ đề tự do").', 'error');
      return;
    }

    this.toast('AI đang nghiên cứu tài liệu và soạn đề thi...', 'info');

    window.api.post('/api/v1/quizzes/generate', {
      title,
      source_type: type,
      course_id: courseId ? parseInt(courseId, 10) : null,
      source_document_id: (type === 'document' && docId) ? parseInt(docId, 10) : null,
      total_questions: total,
      difficulty_level: diff,
      duration_minutes: duration,
    })
      .then(() => {
        this.closeModal('gen-quiz-modal');
        this.toast('Đã tạo đề thi trắc nghiệm sát nội dung tài liệu!', 'success');
        this.loadQuizList();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  shuffleCopy(arr) {
    const copy = [...arr];
    for (let i = copy.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
  }

  startQuiz(quizId) {
    const shouldShuffle = !!document.getElementById('quiz-shuffle-toggle')?.checked;
    window.api.get(`/api/v1/quizzes/${quizId}`)
      .then(res => {
        this.activeQuiz = res.data;
        this.quizStartTime = Date.now();
        let questions = [...(this.activeQuiz.questions || [])];
        if (shouldShuffle) {
          questions = this.shuffleCopy(questions).map(q => ({
            ...q,
            options: this.shuffleCopy(q.options || []),
          }));
        }
        this.activeQuiz.renderedQuestions = questions;

        document.getElementById('quiz-runner-container').style.display = 'block';
        document.getElementById('quiz-list-container').style.display = 'none';
        document.getElementById('quiz-result-container').style.display = 'none';

        document.getElementById('runner-quiz-title').textContent = `${this.activeQuiz.title}${shouldShuffle ? ' (Đã trộn đề)' : ''}`;
        let secondsLeft = (this.activeQuiz.duration_minutes || 15) * 60;

        const timerDisplay = document.getElementById('runner-timer');
        clearInterval(this.quizTimerInterval);
        this.quizTimerInterval = setInterval(() => {
          secondsLeft--;
          const m = Math.floor(Math.max(0, secondsLeft) / 60).toString().padStart(2, '0');
          const s = (Math.max(0, secondsLeft) % 60).toString().padStart(2, '0');
          timerDisplay.textContent = `${m}:${s}`;

          if (secondsLeft <= 0) {
            clearInterval(this.quizTimerInterval);
            this.toast('Hết thời gian làm bài! Đang tự động nộp bài...', 'warning');
            this.submitQuizAnswers();
          }
        }, 1000);

        // Render questions (display sequential visual labels A/B/C/D even when options shuffled, submitting original opt.key)
        const displayLetters = ['A', 'B', 'C', 'D'];
        const questionsBox = document.getElementById('runner-questions-box');
        questionsBox.innerHTML = questions.map((q, idx) => `
          <div class="card" style="margin-bottom:1.25rem;">
            <div style="font-weight:700; margin-bottom:0.75rem;">Câu ${idx + 1}: ${escapeHtml(q.question_text)}</div>
            <div style="display:flex; flex-direction:column; gap:0.5rem;">
              ${(q.options || []).map((opt, oi) => `
                <label style="display:flex; align-items:center; gap:0.5rem; padding:0.55rem 0.65rem; border:1px solid var(--border-color); border-radius:var(--radius-sm); cursor:pointer;">
                  <input type="radio" name="q_${q.id}" value="${escapeHtml(opt.key)}">
                  <span><strong>${displayLetters[oi] || escapeHtml(opt.key)}.</strong> ${escapeHtml(opt.text)}</span>
                </label>
              `).join('')}
            </div>
          </div>
        `).join('');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  submitQuizAnswers() {
    if (!this.activeQuiz) return;
    clearInterval(this.quizTimerInterval);

    const answers = [];
    const targetQuestions = this.activeQuiz.renderedQuestions || this.activeQuiz.questions || [];
    targetQuestions.forEach(q => {
      const selected = document.querySelector(`input[name="q_${q.id}"]:checked`);
      answers.push({
        question_id: q.id,
        selected_option: selected ? selected.value : null,
      });
    });

    const elapsedSeconds = this.quizStartTime
      ? Math.max(10, Math.round((Date.now() - this.quizStartTime) / 1000))
      : 120;

    window.api.post(`/api/v1/quizzes/${this.activeQuiz.id}/submit`, {
      answers,
      time_spent_seconds: elapsedSeconds,
    })
      .then(res => {
        const d = res.data;
        this.lastQuizResult = d;

        document.getElementById('quiz-runner-container').style.display = 'none';
        document.getElementById('quiz-result-container').style.display = 'block';

        document.getElementById('result-score').textContent = `${d.score}%`;
        document.getElementById('result-correct').textContent = `${d.total_correct}/${d.total_questions}`;

        // Topics summary & Action Bridges
        const summaryEl = document.getElementById('result-topics-summary');
        if (summaryEl) {
          const strongBadges = (d.strong_topics || []).map(t => `<span class="badge badge-success">Vững: ${escapeHtml(t)}</span>`);
          const weakBadges = (d.weak_topics || []).map(t => `<span class="badge badge-danger">Cần ôn: ${escapeHtml(t)}</span>`);
          summaryEl.innerHTML = [...strongBadges, ...weakBadges].join(' ');
        }

        const wrongItems = (d.detailed_results || []).filter(r => !r.is_correct);
        const btnFc = document.getElementById('btn-wrong-to-flashcards');
        const btnAi = document.getElementById('btn-wrong-to-ai');
        const btnTask = document.getElementById('btn-weak-to-task');
        if (btnFc) btnFc.style.display = wrongItems.length > 0 ? 'inline-flex' : 'none';
        if (btnAi) btnAi.style.display = wrongItems.length > 0 ? 'inline-flex' : 'none';
        if (btnTask) btnTask.style.display = (wrongItems.length > 0 || (d.weak_topics && d.weak_topics.length > 0)) ? 'inline-flex' : 'none';

        // Render detailed results with explanations
        const detailsBox = document.getElementById('result-details-box');
        detailsBox.innerHTML = d.detailed_results.map((r, idx) => `
          <div class="card" style="margin-bottom:1rem; border-left:4px solid ${r.is_correct ? 'var(--success-color)' : 'var(--danger-color)'};">
            <div style="font-weight:600; margin-bottom:0.25rem;">
              Câu ${idx + 1}: ${r.is_correct ? '✅ Đúng' : '❌ Sai'}
              (Chọn: ${escapeHtml(r.selected_option || 'Bỏ qua')} • Đáp án đúng: ${escapeHtml(r.correct_option)}${r.correct_option_text ? ` — ${escapeHtml(r.correct_option_text)}` : ''})
            </div>
            ${r.question_text ? `<div style="font-size:0.88rem; margin:0.3rem 0;">${escapeHtml(r.question_text)}</div>` : ''}
            <div style="font-size:0.875rem; color:var(--text-secondary); background:var(--bg-secondary); padding:0.5rem; border-radius:var(--radius-sm); margin-top:0.5rem;">
              <strong>Giải thích chi tiết:</strong> ${escapeHtml(r.explanation)}
            </div>
          </div>
        `).join('');

        this.loadUnreadNotifications();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  createFlashcardsFromWrongAnswers() {
    const r = this.lastQuizResult;
    if (!r || !r.quiz_id) return;
    const wrongIds = (r.detailed_results || []).filter(item => !item.is_correct).map(item => item.question_id);
    if (wrongIds.length === 0) {
      this.toast('Bạn không có câu trả lời sai nào.', 'info');
      return;
    }

    window.api.post('/api/v1/flashcards/from-wrong-answers', {
      quiz_id: r.quiz_id,
      question_ids: wrongIds,
    })
      .then(res => {
        this.toast(res.message || 'Đã chuyển các câu sai sang bộ Flashcards SM-2!', 'success');
        this.switchView('flashcards');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  askAiAboutWrongQuizAnswers() {
    const r = this.lastQuizResult;
    if (!r) return;
    const wrongItems = (r.detailed_results || []).filter(item => !item.is_correct).slice(0, 4);
    if (wrongItems.length === 0) return;

    const promptText = `Tôi vừa làm bài kiểm tra "${r.quiz_title || 'Trắc nghiệm'}" đạt ${r.score}%. Hãy giải thích chi tiết giúp tôi các câu tôi làm sai sau đây:\n\n` +
      wrongItems.map((w, i) => `${i + 1}. ${w.question_text || 'Câu hỏi'}\n- Tôi chọn: ${w.selected_option || 'Bỏ qua'}\n- Đáp án đúng: ${w.correct_option}. ${w.correct_option_text || ''}`).join('\n\n');

    this.toast('Đang gửi các câu sai sang Gia sư AI để phân tích chi tiết...', 'info');
    window.api.post('/api/v1/chat/conversations', {
      title: `Phân tích lỗi: ${r.quiz_title || 'Quiz'}`,
      learning_mode: 'exercise_tutor',
      course_id: r.course_id || null,
    })
      .then(convRes => {
        const convId = convRes.data.id;
        return window.api.post('/api/v1/chat/messages', {
          conversation_id: convId,
          content: promptText,
        }).then(() => convId);
      })
      .then(convId => {
        this.activeConversationId = convId;
        this.switchView('assistant');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  createRevisionTaskFromQuiz() {
    const r = this.lastQuizResult;
    if (!r) return;
    const weakLabel = (r.weak_topics && r.weak_topics.length > 0)
      ? r.weak_topics.join(', ')
      : (r.quiz_title || 'Kiến thức bài kiểm tra');

    window.api.post('/api/v1/tasks', {
      title: `Ôn tập điểm yếu: ${weakLabel}`.slice(0, 190),
      description: `Tạo tự động từ kết quả Quiz "${r.quiz_title || ''}" (${r.score}%).`,
      task_type: 'revision',
      priority: 'high',
      course_id: r.course_id || null,
    })
      .then(() => {
        this.toast('Đã thêm nhiệm vụ ôn tập vào Study Planner!', 'success');
        this.switchView('productivity');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  exitQuizResult() {
    document.getElementById('quiz-result-container').style.display = 'none';
    document.getElementById('quiz-list-container').style.display = 'block';
    this.loadQuizList();
  }

  // ----------------------------------------------------------------------------
  // Flashcards Panel (SM-2 Spaced Repetition)
  // ----------------------------------------------------------------------------
  loadFlashcards() {
    this.ensureTaxonomyLoaded();
    window.api.get('/api/v1/flashcards/sets')
      .then(res => {
        const sets = res.data || [];
        const container = document.getElementById('flashcard-sets-grid');
        if (sets.length === 0) {
          container.innerHTML = '<div class="text-muted" style="grid-column:1/-1; padding:2rem;">Chưa có bộ Flashcard nào. Hãy tạo bộ thẻ thủ công hoặc sinh tự động từ tài liệu!</div>';
          return;
        }

        container.innerHTML = sets.map(s => {
          const due = Number(s.due_cards || 0);
          const total = Number(s.total_cards || 0);
          const studyBtn = due > 0
            ? `<button class="btn btn-primary btn-sm" style="flex:1;" onclick="app.startReviewSet(${s.id}, 'due')">Ôn ${due} thẻ đến hạn</button>`
            : `<button class="btn btn-secondary btn-sm" style="flex:1;" onclick="app.startReviewSet(${s.id}, 'all')">Ôn tự do (${total} thẻ)</button>`;
          return `
            <div class="card" style="display:flex; flex-direction:column; justify-content:space-between;">
              <div>
                ${s.course_code ? `<span class="badge" style="margin-bottom:0.4rem;">${escapeHtml(s.course_code)}</span>` : ''}
                <div style="font-weight:700; font-size:1.05rem; margin-bottom:0.25rem;">${escapeHtml(s.title)}</div>
                <div style="font-size:0.825rem; color:var(--text-muted); margin-bottom:0.75rem;">${escapeHtml(s.description || 'Bộ thẻ ôn tập')}</div>
                ${s.document_title ? `<div style="font-size:0.74rem; color:var(--text-secondary); margin-bottom:0.65rem;">📄 Nguồn: ${escapeHtml(s.document_title)}</div>` : ''}
                <div style="display:flex; gap:0.5rem; margin-bottom:1rem; flex-wrap:wrap;">
                  <span class="badge badge-black">${total} thẻ</span>
                  ${due > 0 ? `<span class="badge badge-danger">${due} thẻ cần ôn</span>` : '<span class="badge badge-success">Đã ôn xong hôm nay</span>'}
                </div>
              </div>
              <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                ${studyBtn}
                <button class="btn btn-outline btn-sm" onclick="app.manageFlashcardSet(${s.id})">Sửa / Xem thẻ</button>
                <button class="btn btn-outline btn-sm" style="color:var(--danger-color);" onclick="app.deleteFlashcardSet(${s.id})" title="Xóa bộ thẻ">Xóa</button>
              </div>
            </div>
          `;
        }).join('');
      })
      .catch(err => console.error(err));
  }

  handleCreateFlashcardSet(event) {
    event.preventDefault();
    const title = document.getElementById('fc-set-title').value.trim();
    const courseId = document.getElementById('fc-set-course')?.value;
    const desc = document.getElementById('fc-set-desc').value.trim();

    window.api.post('/api/v1/flashcards/sets', {
      title,
      course_id: courseId ? parseInt(courseId, 10) : null,
      description: desc || null,
    })
      .then(() => {
        this.closeModal('new-fc-set-modal');
        document.getElementById('fc-set-title').value = '';
        document.getElementById('fc-set-desc').value = '';
        this.toast('Tạo bộ thẻ Flashcard mới thành công!', 'success');
        this.loadFlashcards();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  handleGenerateFlashcardsFromDoc(event) {
    event.preventDefault();
    const docId = document.getElementById('gen-fc-doc-select').value;
    const title = document.getElementById('gen-fc-title').value.trim();
    const maxCards = parseInt(document.getElementById('gen-fc-count').value || '6', 10);

    if (!docId) {
      this.toast('Vui lòng chọn một tài liệu để trích xuất Flashcards.', 'error');
      return;
    }

    this.toast('Đang trích xuất khái niệm từ tài liệu thành Flashcards...', 'info');
    window.api.post('/api/v1/flashcards/generate-from-doc', {
      document_id: parseInt(docId, 10),
      title: title || null,
      max_cards: maxCards,
    })
      .then(res => {
        this.closeModal('gen-fc-doc-modal');
        document.getElementById('gen-fc-title').value = '';
        this.toast(res.message || 'Sinh bộ Flashcards thành công!', 'success');
        this.loadFlashcards();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  openAddCardModal(setId) {
    document.getElementById('fc-card-modal-title').textContent = 'Thêm Thẻ Ghi nhớ Mới';
    document.getElementById('fc-card-set-id').value = String(setId);
    document.getElementById('fc-card-edit-id').value = '';
    document.getElementById('fc-card-front').value = '';
    document.getElementById('fc-card-back').value = '';
    document.getElementById('fc-card-hint').value = '';
    this.showModal('new-fc-card-modal');
  }

  openEditCardModal(cardId) {
    const card = (this.managedFlashcards || []).find(c => Number(c.id) === Number(cardId));
    if (!card) return;
    document.getElementById('fc-card-modal-title').textContent = 'Chỉnh sửa Thẻ Ghi nhớ';
    document.getElementById('fc-card-set-id').value = String(card.set_id);
    document.getElementById('fc-card-edit-id').value = String(card.id);
    document.getElementById('fc-card-front').value = card.front_text || '';
    document.getElementById('fc-card-back').value = card.back_text || '';
    document.getElementById('fc-card-hint').value = card.hint || '';
    this.showModal('new-fc-card-modal');
  }

  handleSaveFlashcardItem(event) {
    event.preventDefault();
    const setId = document.getElementById('fc-card-set-id').value;
    const editId = document.getElementById('fc-card-edit-id')?.value.trim();
    const front = document.getElementById('fc-card-front').value.trim();
    const back = document.getElementById('fc-card-back').value.trim();
    const hint = document.getElementById('fc-card-hint').value.trim();

    const payload = { front_text: front, back_text: back, hint: hint || null };
    const req = editId
      ? window.api.put(`/api/v1/flashcards/${editId}`, payload)
      : window.api.post(`/api/v1/flashcards/sets/${setId}/cards`, payload);

    req.then(() => {
      this.closeModal('new-fc-card-modal');
      this.toast(editId ? 'Đã cập nhật nội dung thẻ!' : 'Đã thêm thẻ mới vào bộ!', 'success');
      this.loadFlashcards();
      if (this.lastManagedSetId && Number(this.lastManagedSetId) === Number(setId)) {
        this.manageFlashcardSet(setId);
      }
    })
      .catch(err => this.toast(err.message, 'error'));
  }

  manageFlashcardSet(setId) {
    this.lastManagedSetId = setId;
    this.showModal('manage-fc-set-modal');
    const listEl = document.getElementById('manage-fc-cards-list');
    if (listEl) listEl.innerHTML = '<div class="text-muted">Đang tải danh sách thẻ...</div>';

    const addBtn = document.getElementById('manage-fc-add-btn');
    if (addBtn) addBtn.onclick = () => this.openAddCardModal(setId);

    window.api.get(`/api/v1/flashcards/sets/${setId}`)
      .then(res => {
        const { set, cards, total_count, due_count } = res.data;
        this.managedFlashcards = cards || [];
        document.getElementById('manage-fc-set-title').textContent = `Bộ thẻ: ${set.title}`;
        document.getElementById('manage-fc-set-meta').textContent = `${total_count ?? cards.length} thẻ • ${due_count ?? 0} thẻ đến hạn ôn hôm nay`;

        if (!cards || cards.length === 0) {
          listEl.innerHTML = '<div class="text-muted" style="padding:1rem;">Bộ thẻ này đang trống. Bấm "+ Thêm thẻ mới" để tạo thẻ đầu tiên!</div>';
          return;
        }

        const nowMs = Date.now();
        listEl.innerHTML = cards.map(c => {
          const isDue = !c.next_review_at || Date.parse(c.next_review_at.replace(' ', 'T')) <= nowMs;
          const scheduleBadge = isDue
            ? '<span class="badge badge-danger">Đến hạn ôn ngay</span>'
            : `<span class="badge badge-success">Ôn lại sau ${c.interval_days} ngày (${(c.next_review_at || '').slice(0, 10)})</span>`;
          return `
            <div style="border:1px solid var(--border-color); border-radius:var(--radius-sm); padding:0.75rem; background:#fff;">
              <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem;">
                <div style="font-weight:700; font-size:0.92rem;">${escapeHtml(c.front_text)}</div>
                ${scheduleBadge}
              </div>
              <div style="font-size:0.84rem; color:var(--text-secondary); margin:0.35rem 0; white-space:pre-wrap;">${escapeHtml(c.back_text)}</div>
              ${c.hint ? `<div style="font-size:0.75rem; color:var(--text-muted);">Gợi ý: ${escapeHtml(c.hint)}</div>` : ''}
              <div style="display:flex; justify-content:flex-end; gap:0.35rem; margin-top:0.5rem;">
                <button type="button" class="btn btn-outline btn-sm" onclick="app.openEditCardModal(${c.id})">Sửa</button>
                <button type="button" class="btn btn-outline btn-sm" style="color:var(--danger-color);" onclick="app.deleteFlashcardItem(${c.id}, ${setId})">Xóa</button>
              </div>
            </div>
          `;
        }).join('');
      })
      .catch(err => {
        if (listEl) listEl.innerHTML = `<div style="color:var(--danger-color);">${escapeHtml(err.message)}</div>`;
      });
  }

  deleteFlashcardItem(cardId, setId) {
    if (!confirm('Xóa thẻ này khỏi bộ Flashcard?')) return;
    window.api.delete(`/api/v1/flashcards/${cardId}`)
      .then(() => {
        this.toast('Đã xóa thẻ Flashcard.', 'info');
        this.loadFlashcards();
        this.manageFlashcardSet(setId);
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  deleteFlashcardSet(setId) {
    if (!confirm('Xóa toàn bộ bộ thẻ Flashcard này?')) return;
    window.api.delete(`/api/v1/flashcards/sets/${setId}`)
      .then(() => {
        this.toast('Đã xóa bộ Flashcard.', 'info');
        this.loadFlashcards();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  startReviewSet(setId, mode = 'all') {
    window.api.get(`/api/v1/flashcards/sets/${setId}`, { mode })
      .then(res => {
        const { set, cards } = res.data;
        if (!cards || cards.length === 0) {
          this.toast(
            mode === 'due'
              ? 'Tuyệt vời! Bộ này đã hoàn thành hết thẻ đến hạn hôm nay.'
              : 'Bộ Flashcard này chưa có thẻ nào. Hãy bấm "Sửa / Xem thẻ" để thêm nội dung.',
            'info'
          );
          return;
        }

        this.activeFlashcardSetId = setId;
        this.activeFlashcards = cards;
        this.activeFlashcardIndex = 0;

        document.getElementById('flashcard-sets-view').style.display = 'none';
        document.getElementById('flashcard-study-view').style.display = 'block';
        document.getElementById('flashcard-stage-wrap').style.display = 'block';
        document.getElementById('flashcard-complete-banner').style.display = 'none';
        document.getElementById('study-set-title').textContent = `${set.title}${mode === 'due' ? ' (Đến hạn hôm nay)' : ' (Ôn tự do)'}`;

        this.renderCurrentCard();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  predictSm2Days(card, rating) {
    if (rating === 'again') return 1;
    const rep = Number(card.repetition_level || 0);
    const ef0 = Number(card.ease_factor || 2.5);
    const prevInt = Math.min(180, Math.max(1, Number(card.interval_days || 1)));
    const q = rating === 'hard' ? 1 : (rating === 'good' ? 2 : 3);
    const nextEf = Math.max(1.30, Math.min(2.80, ef0 + (0.1 - (3 - q) * (0.08 + (3 - q) * 0.02))));

    if (rep === 0) return rating === 'hard' ? 1 : (rating === 'good' ? 3 : 6);
    if (rep === 1) return rating === 'hard' ? Math.max(2, Math.min(4, Math.round(prevInt * 1.2))) : (rating === 'good' ? 6 : 10);
    const mult = rating === 'hard' ? Math.max(1.10, nextEf * 0.65) : (rating === 'good' ? nextEf : nextEf * 1.25);
    return Math.min(180, Math.max(prevInt + (rating === 'easy' ? 2 : 1), Math.round(prevInt * mult)));
  }

  renderCurrentCard() {
    const stageWrap = document.getElementById('flashcard-stage-wrap');
    const completeBanner = document.getElementById('flashcard-complete-banner');

    if (this.activeFlashcardIndex >= this.activeFlashcards.length) {
      if (stageWrap) stageWrap.style.display = 'none';
      if (completeBanner) completeBanner.style.display = 'block';
      document.getElementById('study-card-progress').textContent = 'Hoàn thành phiên ôn';
      return;
    }

    if (stageWrap) stageWrap.style.display = 'block';
    if (completeBanner) completeBanner.style.display = 'none';

    const card = this.activeFlashcards[this.activeFlashcardIndex];
    document.getElementById('study-card-front').textContent = card.front_text;
    document.getElementById('study-card-back').textContent = card.back_text;
    const hintEl = document.getElementById('study-card-hint');
    if (hintEl) hintEl.textContent = card.hint ? `Gợi ý: ${card.hint}` : '';
    document.getElementById('study-card-progress').textContent = `Thẻ ${this.activeFlashcardIndex + 1}/${this.activeFlashcards.length}`;

    // Dynamic SM-2 interval predictions for this card
    const lblAgain = document.getElementById('fc-rate-again-label');
    const lblHard = document.getElementById('fc-rate-hard-label');
    const lblGood = document.getElementById('fc-rate-good-label');
    const lblEasy = document.getElementById('fc-rate-easy-label');
    if (lblAgain) lblAgain.textContent = `Quên (${this.predictSm2Days(card, 'again')} ngày)`;
    if (lblHard) lblHard.textContent = `Khó (${this.predictSm2Days(card, 'hard')} ngày)`;
    if (lblGood) lblGood.textContent = `Nhớ (${this.predictSm2Days(card, 'good')} ngày)`;
    if (lblEasy) lblEasy.textContent = `Dễ dàng (${this.predictSm2Days(card, 'easy')} ngày)`;

    // Reset flip
    const inner = document.getElementById('study-card-inner');
    if (inner) inner.classList.remove('flipped');
  }

  exitFlashcardStudy() {
    document.getElementById('flashcard-study-view').style.display = 'none';
    document.getElementById('flashcard-sets-view').style.display = 'block';
    this.loadFlashcards();
  }

  flipCard() {
    const inner = document.getElementById('study-card-inner');
    if (inner) inner.classList.toggle('flipped');
  }

  rateCard(rating) {
    const card = this.activeFlashcards[this.activeFlashcardIndex];
    window.api.post(`/api/v1/flashcards/${card.id}/review`, { rating })
      .then(() => {
        this.activeFlashcardIndex++;
        this.renderCurrentCard();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  // ----------------------------------------------------------------------------
  // Productivity Panel (Tasks, Pomodoro & Notes)
  // ----------------------------------------------------------------------------
  loadProductivity() {
    this.ensureTaxonomyLoaded();
    this.loadTasks();
    this.loadNotes();
  }

  loadTasks() {
    window.api.get('/api/v1/tasks')
      .then(res => {
        const tasks = res.data || [];
        this.cachedTasks = tasks;
        const todoCol = document.getElementById('task-col-todo');
        const progCol = document.getElementById('task-col-inprogress');
        const doneCol = document.getElementById('task-col-completed');

        todoCol.innerHTML = '';
        progCol.innerHTML = '';
        doneCol.innerHTML = '';

        // Populate Pomodoro task picker with incomplete tasks
        const activeTasks = tasks.filter(t => t.status !== 'completed');
        this.fillSelectOptions(
          'pomodoro-task-select',
          activeTasks,
          '-- Học tự do (Không gắn nhiệm vụ) --',
          t => `${t.course_code ? `[${t.course_code}] ` : ''}${t.title}`
        );

        tasks.forEach(t => {
          const courseBadge = t.course_code ? `<span class="badge" style="margin-bottom:0.3rem;">${escapeHtml(t.course_code)}</span>` : '';
          const startBtn = t.status === 'todo'
            ? `<button class="btn btn-outline btn-sm" onclick="app.updateTaskStatus(${t.id}, 'in_progress')" title="Bắt đầu làm">▶ Làm</button>`
            : '';
          const focusBtn = t.status !== 'completed'
            ? `<button class="btn btn-secondary btn-sm" onclick="app.startPomodoroForTask(${t.id})" title="Bật Pomodoro cho nhiệm vụ này">⏱️</button>`
            : '';
          const doneBtn = t.status !== 'completed'
            ? `<button class="btn btn-primary btn-sm" onclick="app.updateTaskStatus(${t.id}, 'completed')">Xong</button>`
            : '';

          const cardHtml = `
            <div class="card" style="margin-bottom:0.75rem;">
              ${courseBadge}
              <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.35rem;">
                <div style="font-weight:600; font-size:0.9rem;">${escapeHtml(t.title)}</div>
                <span class="badge ${t.priority === 'urgent' ? 'badge-danger' : ''}">${escapeHtml(t.priority)}</span>
              </div>
              <div style="font-size:0.75rem; color:var(--text-muted); margin:0.35rem 0;">
                Hạn chót: ${t.due_date ? t.due_date.slice(0, 16) : 'Không có'}
              </div>
              <div style="display:flex; flex-wrap:wrap; justify-content:flex-end; gap:0.25rem; margin-top:0.5rem;">
                ${startBtn}
                ${focusBtn}
                ${doneBtn}
                <button class="btn btn-outline btn-sm" onclick="app.deleteTask(${t.id})">Xóa</button>
              </div>
            </div>
          `;

          if (t.status === 'completed') doneCol.innerHTML += cardHtml;
          else if (t.status === 'in_progress') progCol.innerHTML += cardHtml;
          else todoCol.innerHTML += cardHtml;
        });
      })
      .catch(err => console.error(err));
  }

  handleCreateTask(event) {
    event.preventDefault();
    const title = document.getElementById('task-title').value.trim();
    const courseId = document.getElementById('task-course')?.value;
    const type = document.getElementById('task-type').value;
    const prio = document.getElementById('task-prio').value;
    const due = document.getElementById('task-due').value;

    window.api.post('/api/v1/tasks', {
      title,
      course_id: courseId ? parseInt(courseId, 10) : null,
      task_type: type,
      priority: prio,
      due_date: due || null,
    })
      .then(() => {
        this.closeModal('new-task-modal');
        document.getElementById('task-title').value = '';
        this.toast('Thêm nhiệm vụ thành công!', 'success');
        this.loadTasks();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  updateTaskStatus(taskId, status) {
    window.api.put(`/api/v1/tasks/${taskId}`, { status })
      .then(() => {
        this.toast('Cập nhật trạng thái nhiệm vụ.', 'info');
        this.loadTasks();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  deleteTask(taskId) {
    window.api.delete(`/api/v1/tasks/${taskId}`)
      .then(() => {
        this.toast('Đã xóa nhiệm vụ.', 'info');
        this.loadTasks();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  // Pomodoro
  changePomodoroDuration() {
    const sel = document.getElementById('pomodoro-duration-select');
    const mins = sel ? parseInt(sel.value || '25', 10) : 25;
    this.pausePomodoro();
    this.pomodoroDurationMinutes = mins;
    this.pomodoroTimeLeft = mins * 60;
    this.updatePomodoroDisplay();
  }

  startPomodoroForTask(taskId) {
    const sel = document.getElementById('pomodoro-task-select');
    if (sel) sel.value = String(taskId);
    this.startPomodoro();
    const panel = document.getElementById('panel-productivity');
    if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    this.toast('Đã liên kết nhiệm vụ vào bộ đếm Pomodoro!', 'info');
  }

  startPomodoro() {
    if (this.pomodoroTimer) return;
    this.pomodoroTimer = setInterval(() => {
      this.pomodoroTimeLeft--;
      this.updatePomodoroDisplay();

      if (this.pomodoroTimeLeft <= 0) {
        clearInterval(this.pomodoroTimer);
        this.pomodoroTimer = null;
        this.playBeep();
        this.recordPomodoroSession(this.pomodoroDurationMinutes, this.pomodoroDurationMinutes);
        this.pomodoroTimeLeft = this.pomodoroDurationMinutes * 60;
        this.updatePomodoroDisplay();
      }
    }, 1000);
  }

  pausePomodoro() {
    clearInterval(this.pomodoroTimer);
    this.pomodoroTimer = null;
  }

  resetPomodoro() {
    this.pausePomodoro();
    const sel = document.getElementById('pomodoro-duration-select');
    this.pomodoroDurationMinutes = sel ? parseInt(sel.value || '25', 10) : 25;
    this.pomodoroTimeLeft = this.pomodoroDurationMinutes * 60;
    this.updatePomodoroDisplay();
  }

  finishPomodoroEarly() {
    this.pausePomodoro();
    const elapsedSecs = Math.max(60, (this.pomodoroDurationMinutes * 60) - this.pomodoroTimeLeft);
    const actualMins = Math.max(1, Math.round(elapsedSecs / 60));
    this.recordPomodoroSession(this.pomodoroDurationMinutes, actualMins);
    this.pomodoroTimeLeft = this.pomodoroDurationMinutes * 60;
    this.updatePomodoroDisplay();
  }

  recordPomodoroSession(plannedMinutes, actualMinutes) {
    const taskSel = document.getElementById('pomodoro-task-select');
    const taskId = taskSel && taskSel.value ? parseInt(taskSel.value, 10) : null;
    const matchedTask = taskId ? this.cachedTasks.find(t => Number(t.id) === taskId) : null;
    const courseId = matchedTask && matchedTask.course_id ? parseInt(matchedTask.course_id, 10) : null;

    window.api.post('/api/v1/sessions', {
      task_id: taskId,
      course_id: courseId,
      session_type: this.pomodoroMode,
      duration_minutes: plannedMinutes,
      actual_minutes: actualMinutes,
    })
      .then(() => {
        this.toast(`Đã ghi nhận phiên học tập trung (${actualMinutes} phút)!`, 'success');
        this.loadTasks();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  updatePomodoroDisplay() {
    const m = Math.floor(Math.max(0, this.pomodoroTimeLeft) / 60).toString().padStart(2, '0');
    const s = (Math.max(0, this.pomodoroTimeLeft) % 60).toString().padStart(2, '0');
    const display = document.getElementById('pomodoro-timer-digits');
    if (display) display.textContent = `${m}:${s}`;
  }

  playBeep() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(800, ctx.currentTime);
      osc.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.4);
    } catch {}
  }

  // Study Notes
  loadNotes() {
    window.api.get('/api/v1/notes')
      .then(res => {
        const notes = res.data || [];
        this.cachedNotes = notes;
        const container = document.getElementById('notes-grid');
        if (notes.length === 0) {
          container.innerHTML = '<div class="text-muted" style="padding:1rem;">Chưa có ghi chú nào. Hãy tạo ghi chú Markdown đầu tiên!</div>';
          return;
        }

        container.innerHTML = notes.map(n => `
          <div class="card" style="margin-bottom:0.75rem;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.4rem;">
              <div>
                <div style="font-weight:700;">${escapeHtml(n.title)}</div>
                ${(n.course_name || n.document_title) ? `<div style="font-size:0.72rem; color:var(--text-muted);">${[n.course_name, n.document_title].filter(Boolean).map(escapeHtml).join(' • ')}</div>` : ''}
              </div>
              <div style="display:flex; gap:0.25rem;">
                <button class="btn btn-outline btn-sm" onclick="app.openEditNoteModal(${n.id})">Sửa</button>
                <button class="btn btn-outline btn-sm" onclick="app.deleteNote(${n.id})">Xóa</button>
              </div>
            </div>
            <div style="font-size:0.875rem; color:var(--text-secondary); margin-top:0.5rem; white-space:pre-wrap;">${escapeHtml(n.content_markdown)}</div>
          </div>
        `).join('');
      })
      .catch(err => console.error(err));
  }

  openCreateNoteModal() {
    document.getElementById('note-modal-title').textContent = 'Tạo Ghi chú Học tập mới';
    document.getElementById('note-edit-id').value = '';
    document.getElementById('note-title').value = '';
    document.getElementById('note-content').value = '';
    const courseEl = document.getElementById('note-course');
    const docEl = document.getElementById('note-doc');
    if (courseEl) courseEl.value = '';
    if (docEl) docEl.value = '';
    this.showModal('new-note-modal');
  }

  openEditNoteModal(noteId) {
    const note = this.cachedNotes.find(n => Number(n.id) === Number(noteId));
    if (!note) return;
    document.getElementById('note-modal-title').textContent = 'Chỉnh sửa Ghi chú Học tập';
    document.getElementById('note-edit-id').value = String(note.id);
    document.getElementById('note-title').value = note.title || '';
    document.getElementById('note-content').value = note.content_markdown || '';
    this.showModal('new-note-modal');
    Promise.all([this.ensureTaxonomyLoaded(), this.loadAccessibleDocumentSelects()])
      .then(() => {
        const courseEl = document.getElementById('note-course');
        const docEl = document.getElementById('note-doc');
        if (courseEl) courseEl.value = note.course_id ? String(note.course_id) : '';
        if (docEl) docEl.value = note.document_id ? String(note.document_id) : '';
      });
  }

  handleSaveNote(event) {
    event.preventDefault();
    const editId = document.getElementById('note-edit-id')?.value.trim();
    const title = document.getElementById('note-title').value.trim();
    const content = document.getElementById('note-content').value.trim();
    const courseId = document.getElementById('note-course')?.value;
    const docId = document.getElementById('note-doc')?.value;

    const payload = {
      title,
      content_markdown: content,
      course_id: courseId ? parseInt(courseId, 10) : null,
      document_id: docId ? parseInt(docId, 10) : null,
    };

    const req = editId
      ? window.api.put(`/api/v1/notes/${editId}`, payload)
      : window.api.post('/api/v1/notes', payload);

    req.then(() => {
      this.closeModal('new-note-modal');
      this.toast(editId ? 'Cập nhật ghi chú thành công!' : 'Lưu ghi chú thành công!', 'success');
      this.loadNotes();
    })
      .catch(err => this.toast(err.message, 'error'));
  }

  deleteNote(noteId) {
    window.api.delete(`/api/v1/notes/${noteId}`)
      .then(() => {
        this.toast('Đã xóa ghi chú.', 'info');
        this.loadNotes();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  // ----------------------------------------------------------------------------
  // AI Roadmaps Panel
  // ----------------------------------------------------------------------------
  loadRoadmaps() {
    this.ensureTaxonomyLoaded();
    window.api.get('/api/v1/analytics/goals')
      .then(res => {
        const goals = res.data;
        const container = document.getElementById('roadmaps-container');
        if (!goals || goals.length === 0) {
          container.innerHTML = '<div class="text-muted" style="padding:2rem;">Chưa có mục tiêu học tập nào. Nhấn "Thiết lập mục tiêu mới" để AI lập lộ trình!</div>';
          return;
        }

        container.innerHTML = goals.map(g => `
          <div class="card" style="margin-bottom:1.5rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem; gap:0.5rem;">
              <div>
                <div style="font-weight:700; font-size:1.1rem;">${escapeHtml(g.title)}</div>
                <div style="font-size:0.825rem; color:var(--text-muted);">Mục tiêu đến ngày: ${escapeHtml(g.target_date)}</div>
              </div>
              <div style="display:flex; align-items:center; gap:0.4rem;">
                <span class="badge badge-black">${g.progress_percent}% hoàn thành</span>
                <button type="button" class="btn btn-outline btn-sm" style="color:var(--danger-color);" onclick="app.deleteGoal(${g.id})">Xóa</button>
              </div>
            </div>

            <!-- Milestones list -->
            <div style="display:flex; flex-direction:column; gap:0.5rem; margin-top:1rem;">
              ${(g.milestones || []).map(m => `
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.6rem; border:1px solid var(--border-color); border-radius:var(--radius-sm); background:${m.status === 'completed' ? 'var(--bg-secondary)' : '#fff'};">
                  <div>
                    <div style="font-weight:600; font-size:0.875rem; text-decoration:${m.status === 'completed' ? 'line-through' : 'none'};">${escapeHtml(m.title)}</div>
                    <div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(m.description)}</div>
                  </div>
                  <div>
                    ${m.status !== 'completed'
                      ? `<button class="btn btn-primary btn-sm" onclick="app.completeMilestone(${m.id})">Hoàn thành</button>`
                      : '<span class="badge badge-success">Đã đạt</span>'}
                  </div>
                </div>
              `).join('')}
            </div>
          </div>
        `).join('');
      })
      .catch(err => console.error(err));
  }

  handleCreateGoal(event) {
    event.preventDefault();
    const title = document.getElementById('goal-title').value.trim();
    const courseId = document.getElementById('goal-course')?.value;
    const targetDate = document.getElementById('goal-target-date').value;
    const desc = document.getElementById('goal-desc').value.trim();

    this.toast('AI đang nghiên cứu đề cương và hoạch định lộ trình...', 'info');

    window.api.post('/api/v1/analytics/goals', {
      title,
      course_id: courseId ? parseInt(courseId, 10) : null,
      target_date: targetDate,
      target_description: desc,
    })
      .then(() => {
        this.closeModal('new-goal-modal');
        document.getElementById('goal-title').value = '';
        document.getElementById('goal-desc').value = '';
        this.toast('Đã tạo mục tiêu và lộ trình AI sát môn học!', 'success');
        this.loadRoadmaps();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  completeMilestone(milestoneId) {
    window.api.put(`/api/v1/analytics/milestones/${milestoneId}`, { status: 'completed' })
      .then(() => {
        this.toast('Chúc mừng bạn đã vượt qua một cột mốc!', 'success');
        this.loadRoadmaps();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  deleteGoal(goalId) {
    if (!confirm('Xóa mục tiêu học tập và lộ trình này?')) return;
    window.api.delete(`/api/v1/analytics/goals/${goalId}`)
      .then(() => {
        this.toast('Đã xóa mục tiêu học tập.', 'info');
        this.loadRoadmaps();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  // ----------------------------------------------------------------------------
  // Settings & Integrations
  // ----------------------------------------------------------------------------
  loadSettings() {
    this.ensureTaxonomyLoaded().then(() => {
      window.api.get('/api/v1/auth/me')
        .then(res => {
          const u = res.data.user;
          document.getElementById('profile-fullname').value = u.full_name || '';
          document.getElementById('profile-email').value = u.email || '';
          document.getElementById('profile-university').value = u.university_name || '';
          const majorSel = document.getElementById('profile-major');
          if (majorSel) majorSel.value = u.major_id ? String(u.major_id) : '';
          document.getElementById('profile-studentcode').value = u.student_code || '';
          document.getElementById('profile-dailygoal').value = u.daily_study_goal_minutes || 60;
        })
        .catch(() => {});
    });

    window.api.get('/api/v1/integrations/status')
      .then(res => {
        const d = res.data;
        document.getElementById('gcal-status-badge').textContent = d.google_calendar.connected ? 'ĐÃ KẾT NỐI' : 'CHƯA KẾT NỐI';
        document.getElementById('telegram-status-badge').textContent = d.telegram.connected ? 'ĐÃ LIÊN KẾT' : 'CHƯA LIÊN KẾT';
      })
      .catch(() => {});

    window.api.get('/api/v1/notifications/preferences')
      .then(res => {
        const p = res.data;
        document.getElementById('pref-web').checked = !!p.web_enabled;
        document.getElementById('pref-email').checked = !!p.email_enabled;
        document.getElementById('pref-telegram').checked = !!p.telegram_enabled;
      })
      .catch(() => {});
  }

  handleSaveProfile(event) {
    event.preventDefault();
    const fullName = document.getElementById('profile-fullname').value.trim();
    const university = document.getElementById('profile-university').value.trim();
    const majorId = document.getElementById('profile-major')?.value;
    const studentCode = document.getElementById('profile-studentcode').value.trim();
    const dailyGoal = parseInt(document.getElementById('profile-dailygoal').value, 10);

    window.api.put('/api/v1/user/profile', {
      full_name: fullName,
      university_name: university,
      major_id: majorId ? parseInt(majorId, 10) : null,
      student_code: studentCode,
      daily_study_goal_minutes: dailyGoal,
    })
      .then(res => {
        this.currentUser = res.data;
        window.api.setUser(this.currentUser);
        this.renderUserProfileHeader();
        this.toast('Cập nhật hồ sơ cá nhân thành công!', 'success');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  syncGoogleCalendar() {
    this.toast('Đang đồng bộ thử nghiệm trên cục bộ...', 'info');
    window.api.post('/api/v1/integrations/google/sync')
      .then(res => {
        this.toast(res.message, 'success');
        this.loadSettings();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  downloadIcsCalendar() {
    const token = window.api.getToken();
    const headers = token ? { Authorization: `Bearer ${token}` } : {};
    fetch(`${window.api.baseUrl}/api/v1/integrations/google/export-ics`, { headers })
      .then(resp => {
        if (!resp.ok) throw new Error('Không thể xuất lịch học (.ics).');
        return resp.blob();
      })
      .then(blob => {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'studymate-deadlines.ics';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        this.toast('Đã tải tệp lịch .ics! Hãy mở tệp để thêm vào Google Calendar / Outlook.', 'success');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  disconnectGoogleCalendar() {
    if (!confirm('Bạn có chắc muốn ngắt kết nối với Google Calendar?')) return;
    window.api.post('/api/v1/integrations/google/disconnect')
      .then(res => {
        this.toast(res.message, 'info');
        this.loadSettings();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  getTelegramCode() {
    window.api.get('/api/v1/integrations/telegram/code')
      .then(res => {
        alert(res.data.instruction);
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  disconnectTelegram() {
    if (!confirm('Bạn có chắc muốn ngắt kết nối Telegram Bot?')) return;
    window.api.post('/api/v1/integrations/telegram/disconnect')
      .then(res => {
        this.toast(res.message, 'info');
        this.loadSettings();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  handleSavePreferences(event) {
    event.preventDefault();
    const web = document.getElementById('pref-web').checked;
    const email = document.getElementById('pref-email').checked;
    const telegram = document.getElementById('pref-telegram').checked;

    window.api.put('/api/v1/notifications/preferences', {
      web_enabled: web,
      email_enabled: email,
      telegram_enabled: telegram,
    })
      .then(() => {
        this.toast('Đã lưu tùy chọn nhận thông báo.', 'success');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  // ----------------------------------------------------------------------------
  // Notifications Popover
  // ----------------------------------------------------------------------------
  loadUnreadNotifications() {
    window.api.get('/api/v1/notifications')
      .then(res => {
        const badge = document.getElementById('unread-notif-count');
        const count = res.data.unread_count;
        if (badge) {
          badge.textContent = count;
          badge.style.display = count > 0 ? 'inline-block' : 'none';
        }
      })
      .catch(() => {});
  }

  toggleNotifications() {
    const popover = document.getElementById('notifications-popover');
    if (!popover) return;
    const isVisible = popover.style.display === 'block';
    popover.style.display = isVisible ? 'none' : 'block';

    if (!isVisible) {
      window.api.get('/api/v1/notifications')
        .then(res => {
          const list = document.getElementById('notif-items-list');
          const notifs = res.data.notifications;
          if (!notifs || notifs.length === 0) {
            list.innerHTML = '<div class="text-muted" style="padding:1rem;">Không có thông báo mới.</div>';
            return;
          }

          list.innerHTML = notifs.map(n => `
            <div style="padding:0.6rem; border-bottom:1px solid var(--border-color); font-size:0.825rem; ${n.is_read ? 'opacity:0.6;' : 'font-weight:600;'}">
              <div>${escapeHtml(n.title)}</div>
              <div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(n.message)}</div>
            </div>
          `).join('');
        })
        .catch(() => {});
    }
  }

  markAllNotifsRead() {
    window.api.post('/api/v1/notifications/read-all')
      .then(() => {
        this.loadUnreadNotifications();
        this.toggleNotifications();
      })
      .catch(() => {});
  }

  // ----------------------------------------------------------------------------
  // Admin Portal Panel
  // ----------------------------------------------------------------------------
  switchAdminTab(tabName = 'overview') {
    const valid = ['overview', 'taxonomy', 'users', 'governance'];
    const target = valid.includes(tabName) ? tabName : 'overview';
    this.currentAdminTab = target;

    document.querySelectorAll('.subtab-btn[data-admin-tab]').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.adminTab === target);
    });
    valid.forEach(t => {
      const pane = document.getElementById(`admin-subtab-${t}`);
      if (pane) pane.style.display = t === target ? 'block' : 'none';
    });

    if (target === 'overview') this.loadAdminOverview();
    else if (target === 'taxonomy') this.loadAdminTaxonomy();
    else if (target === 'users') this.loadAdminUsers();
    else if (target === 'governance') this.loadAdminGovernance();
  }

  loadAdminPortal() {
    if (this.currentUser?.role_code !== 'admin') {
      this.toast('Bạn không có quyền truy cập khu vực quản trị.', 'error');
      this.switchView('dashboard');
      return;
    }

    this.ensureTaxonomyLoaded();
    this.switchAdminTab(this.currentAdminTab || 'overview');
  }

  loadAdminOverview() {
    window.api.get('/api/v1/admin/dashboard')
      .then(res => {
        const d = res.data;
        document.getElementById('admin-stat-students').textContent = d.stats.total_students;
        document.getElementById('admin-stat-docs').textContent = d.stats.total_documents;
        document.getElementById('admin-stat-pending').textContent = d.stats.pending_docs;
        document.getElementById('admin-stat-tokens').textContent = (d.stats.total_tokens || 0).toLocaleString();

        // Render pending docs table (5 columns)
        const pendingBox = document.getElementById('admin-pending-docs-tbody');
        if (d.pending_documents && d.pending_documents.length > 0) {
          pendingBox.innerHTML = d.pending_documents.map(doc => `
            <tr>
              <td><strong>${escapeHtml(doc.title)}</strong><div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(doc.file_name)}</div></td>
              <td>${doc.course_name ? `${doc.course_code ? `[${escapeHtml(doc.course_code)}] ` : ''}${escapeHtml(doc.course_name)}` : '<span class="text-muted">-</span>'}</td>
              <td>${escapeHtml(doc.author_name)} <div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(doc.author_email)}</div></td>
              <td>${(doc.created_at || '').slice(0, 10)}</td>
              <td>
                <div style="display:flex; flex-wrap:wrap; gap:0.25rem;">
                  <button class="btn btn-outline btn-sm" onclick="app.previewDocument(${doc.id}, true)">Xem trước</button>
                  <button class="btn btn-primary btn-sm" onclick="app.adminApproveDoc(${doc.id})">Phê duyệt</button>
                  <button class="btn btn-secondary btn-sm" onclick="app.adminRejectDoc(${doc.id})">Từ chối</button>
                </div>
              </td>
            </tr>
          `).join('');
        } else {
          pendingBox.innerHTML = '<tr><td colspan="5" class="text-muted" style="text-align:center; padding:1.5rem;">Không có tài liệu nào đang chờ duyệt.</td></tr>';
        }

        // Render Course Engagement Pulse (6 columns)
        const pulseBox = document.getElementById('admin-course-pulse-tbody');
        if (pulseBox) {
          const courses = d.course_engagement || [];
          if (courses.length === 0) {
            pulseBox.innerHTML = '<tr><td colspan="6" class="text-muted" style="text-align:center;">Chưa có môn học nào.</td></tr>';
          } else {
            pulseBox.innerHTML = courses.map(c => `
              <tr>
                <td><span class="badge badge-black">${escapeHtml(c.code)}</span></td>
                <td><strong>${escapeHtml(c.name)}</strong></td>
                <td>${escapeHtml(c.major_name)}</td>
                <td>${c.docs_count}</td>
                <td>${c.quizzes_count}</td>
                <td>${Number(c.avg_score) > 0 ? `<span class="badge ${c.avg_score >= 70 ? 'badge-success' : 'badge-warning'}">${c.avg_score}%</span>` : '<span class="text-muted">Chưa có</span>'}</td>
              </tr>
            `).join('');
          }
        }
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  handleAdminBroadcast(event) {
    event.preventDefault();
    const majorId = document.getElementById('admin-ann-major')?.value;
    const title = document.getElementById('admin-ann-title').value.trim();
    const message = document.getElementById('admin-ann-msg').value.trim();

    window.api.post('/api/v1/admin/announcements', {
      major_id: majorId ? parseInt(majorId, 10) : null,
      title,
      message,
    })
      .then(res => {
        this.toast(res.message || 'Đã gửi thông báo tới sinh viên!', 'success');
        document.getElementById('admin-ann-title').value = '';
        document.getElementById('admin-ann-msg').value = '';
        this.loadUnreadNotifications();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  handleAdminPublishQuiz(event) {
    event.preventDefault();
    const courseId = document.getElementById('admin-quiz-course').value;
    const title = document.getElementById('admin-quiz-title').value.trim();
    const count = parseInt(document.getElementById('admin-quiz-count').value || '5', 10);
    const diff = document.getElementById('admin-quiz-diff').value;

    if (!courseId) {
      this.toast('Vui lòng chọn môn học áp dụng.', 'error');
      return;
    }

    window.api.post('/api/v1/quizzes/generate', {
      title,
      source_type: 'topic',
      course_id: parseInt(courseId, 10),
      total_questions: count,
      difficulty_level: diff,
      duration_minutes: Math.max(10, count * 2),
      is_public: 1,
    })
      .then(() => {
        this.toast('Đã phát hành đề thi chính thức và gửi thông báo tới sinh viên!', 'success');
        document.getElementById('admin-quiz-title').value = '';
        this.loadAdminOverview();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  loadAdminTaxonomy() {
    window.api.get('/api/v1/taxonomy/tree', { include_inactive: 1 })
      .then(res => {
        const tree = res.data;
        const majors = tree.majors || [];
        const courses = tree.courses || [];

        this.fillSelectOptions('adm-course-major', majors, null, m => `${m.code} - ${m.name}`);
        this.fillSelectOptions('adm-chapter-course', courses, null, c => `${c.code} - ${c.name}`);

        // Also sync student-facing active cache
        this.taxonomyTree = {
          majors: majors.filter(m => Number(m.is_active) !== 0),
          courses: courses.filter(c => Number(c.is_active) !== 0),
        };
        this.populateTaxonomySelects(this.taxonomyTree);

        const treeEl = document.getElementById('admin-taxonomy-tree');
        if (!treeEl) return;
        if (majors.length === 0) {
          treeEl.innerHTML = '<div class="text-muted">Chưa có ngành học nào.</div>';
          return;
        }

        treeEl.innerHTML = majors.map(m => {
          const isActive = Number(m.is_active) !== 0;
          const mCourses = m.courses || [];
          return `
            <div style="border:1px solid var(--border-color); border-radius:var(--radius-sm); padding:0.9rem; background:#fff;">
              <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.6rem;">
                <div>
                  <span class="badge badge-black">${escapeHtml(m.code)}</span>
                  <strong style="margin-left:0.35rem;">${escapeHtml(m.name)}</strong>
                  <span class="badge ${isActive ? 'badge-success' : 'badge-danger'}" style="margin-left:0.35rem;">${isActive ? 'Đang mở' : 'Đang ẩn'}</span>
                </div>
                <button class="btn btn-outline btn-sm" onclick="app.toggleAdminMajor(${m.id})">${isActive ? 'Tạm ẩn ngành' : 'Kích hoạt'}</button>
              </div>
              <div style="display:flex; flex-direction:column; gap:0.5rem; padding-left:0.75rem; border-left:2px solid var(--border-color);">
                ${mCourses.length === 0 ? '<div class="text-muted" style="font-size:0.8rem;">Chưa có môn học nào.</div>' : mCourses.map(c => {
                  const cActive = Number(c.is_active) !== 0;
                  const chs = c.chapters || [];
                  return `
                    <div style="background:var(--bg-secondary); padding:0.6rem 0.75rem; border-radius:var(--radius-sm);">
                      <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                        <div>
                          <strong>${escapeHtml(c.code)} - ${escapeHtml(c.name)}</strong>
                          <span class="badge ${cActive ? 'badge-success' : 'badge-danger'}" style="margin-left:0.35rem;">${cActive ? 'Hiển thị' : 'Ẩn'}</span>
                        </div>
                        <button class="btn btn-outline btn-sm" onclick="app.toggleAdminCourse(${c.id})">${cActive ? 'Ẩn môn' : 'Mở môn'}</button>
                      </div>
                      <div style="display:flex; flex-wrap:wrap; gap:0.3rem; margin-top:0.4rem;">
                        ${chs.length === 0 ? '<span class="text-muted" style="font-size:0.74rem;">Chưa có chương</span>' : chs.map(ch => `<span class="badge">C${ch.chapter_number}: ${escapeHtml(ch.title)}</span>`).join('')}
                      </div>
                    </div>
                  `;
                }).join('')}
              </div>
            </div>
          `;
        }).join('');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  handleAdminCreateMajor(event) {
    event.preventDefault();
    const code = document.getElementById('adm-major-code').value.trim();
    const name = document.getElementById('adm-major-name').value.trim();
    window.api.post('/api/v1/admin/majors', { code, name })
      .then(res => {
        this.toast(res.message, 'success');
        document.getElementById('adm-major-code').value = '';
        document.getElementById('adm-major-name').value = '';
        this.loadAdminTaxonomy();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  toggleAdminMajor(id) {
    window.api.post(`/api/v1/admin/majors/${id}/toggle`)
      .then(res => {
        this.toast(res.message, 'info');
        this.loadAdminTaxonomy();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  handleAdminCreateCourse(event) {
    event.preventDefault();
    const majorId = parseInt(document.getElementById('adm-course-major').value, 10);
    const code = document.getElementById('adm-course-code').value.trim();
    const name = document.getElementById('adm-course-name').value.trim();
    window.api.post('/api/v1/admin/courses', { major_id: majorId, code, name })
      .then(res => {
        this.toast(res.message, 'success');
        document.getElementById('adm-course-code').value = '';
        document.getElementById('adm-course-name').value = '';
        this.loadAdminTaxonomy();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  toggleAdminCourse(id) {
    window.api.post(`/api/v1/admin/courses/${id}/toggle`)
      .then(res => {
        this.toast(res.message, 'info');
        this.loadAdminTaxonomy();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  handleAdminCreateChapter(event) {
    event.preventDefault();
    const courseId = parseInt(document.getElementById('adm-chapter-course').value, 10);
    const num = parseInt(document.getElementById('adm-chapter-num').value || '1', 10);
    const title = document.getElementById('adm-chapter-title').value.trim();
    window.api.post('/api/v1/admin/chapters', { course_id: courseId, chapter_number: num, title })
      .then(res => {
        this.toast(res.message, 'success');
        document.getElementById('adm-chapter-title').value = '';
        document.getElementById('adm-chapter-num').value = String(num + 1);
        this.loadAdminTaxonomy();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  loadAdminUsers() {
    const search = document.getElementById('admin-user-search')?.value.trim() || '';
    const params = search ? { search } : {};
    window.api.get('/api/v1/admin/users', params)
      .then(res => {
        const userBox = document.getElementById('admin-users-tbody');
        const users = res.data || [];
        if (users.length === 0) {
          userBox.innerHTML = '<tr><td colspan="6" class="text-muted" style="text-align:center;">Không tìm thấy người dùng phù hợp.</td></tr>';
          return;
        }
        userBox.innerHTML = users.map(u => `
          <tr>
            <td>
              <strong>${escapeHtml(u.full_name)}</strong>
              <div><span class="badge">${escapeHtml(u.role_code)}</span></div>
            </td>
            <td>${escapeHtml(u.email)}</td>
            <td>
              <div style="font-size:0.82rem;">${escapeHtml(u.major_name || 'Chưa chọn ngành')}</div>
              <div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(u.university_name || '')}</div>
            </td>
            <td style="font-size:0.8rem;">
              ${u.docs_count || 0} tài liệu • ${u.quizzes_taken || 0} quiz • ${u.study_minutes || 0} phút
            </td>
            <td><span class="badge ${u.status === 'active' ? 'badge-success' : 'badge-danger'}">${escapeHtml(u.status)}</span></td>
            <td>
              ${u.id !== this.currentUser.id ? `
                <button class="btn btn-outline btn-sm" onclick="app.adminToggleUser(${u.id})">
                  ${u.status === 'active' ? 'Khóa' : 'Mở khóa'}
                </button>
              ` : '<span class="text-muted">Bạn</span>'}
            </td>
          </tr>
        `).join('');
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  loadAdminGovernance() {
    window.api.get('/api/v1/admin/settings')
      .then(res => {
        const fieldsBox = document.getElementById('admin-settings-fields');
        if (!fieldsBox) return;
        const rows = res.data || [];
        fieldsBox.innerHTML = rows.map(s => `
          <div class="form-group" style="margin:0;">
            <label for="setting-${escapeHtml(s.setting_key)}">${escapeHtml(s.setting_key)}</label>
            <input type="text" id="setting-${escapeHtml(s.setting_key)}" class="form-control admin-setting-input" data-key="${escapeHtml(s.setting_key)}" value="${escapeHtml(s.setting_value)}">
            ${s.description ? `<div style="font-size:0.72rem; color:var(--text-muted); margin-top:0.2rem;">${escapeHtml(s.description)}</div>` : ''}
          </div>
        `).join('');
      })
      .catch(err => this.toast(err.message, 'error'));

    window.api.get('/api/v1/admin/ai-usage')
      .then(res => {
        const tbody = document.getElementById('admin-ai-logs-tbody');
        if (!tbody) return;
        const logs = res.data || [];
        tbody.innerHTML = logs.length === 0
          ? '<tr><td colspan="4" class="text-muted" style="text-align:center;">Chưa có nhật ký AI.</td></tr>'
          : logs.map(l => `
              <tr>
                <td><span class="badge">${escapeHtml(l.feature_name)}</span></td>
                <td>${escapeHtml(l.full_name || l.email || 'Guest Demo')}</td>
                <td>${l.total_tokens || 0}</td>
                <td style="font-size:0.75rem; color:var(--text-muted);">${(l.created_at || '').slice(0, 16)}</td>
              </tr>
            `).join('');
      })
      .catch(() => {});

    window.api.get('/api/v1/admin/logs')
      .then(res => {
        const tbody = document.getElementById('admin-sys-logs-tbody');
        if (!tbody) return;
        const logs = res.data || [];
        tbody.innerHTML = logs.length === 0
          ? '<tr><td colspan="4" class="text-muted" style="text-align:center;">Chưa có nhật ký kiểm toán.</td></tr>'
          : logs.map(l => `
              <tr>
                <td><span class="badge badge-black">${escapeHtml(l.action)}</span></td>
                <td>${escapeHtml(l.full_name || l.email || 'System')}</td>
                <td style="font-size:0.75rem;">${escapeHtml(l.ip_address || '-')}</td>
                <td style="font-size:0.75rem; color:var(--text-muted);">${(l.created_at || '').slice(0, 16)}</td>
              </tr>
            `).join('');
      })
      .catch(() => {});
  }

  handleAdminSaveSettings(event) {
    event.preventDefault();
    const payload = {};
    document.querySelectorAll('.admin-setting-input').forEach(inp => {
      const k = inp.dataset.key;
      if (k) payload[k] = inp.value.trim();
    });

    window.api.put('/api/v1/admin/settings', payload)
      .then(res => {
        this.toast(res.message || 'Cập nhật tham số hệ thống thành công!', 'success');
        this.loadAdminGovernance();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  adminApproveDoc(docId) {
    if (!confirm('Xác nhận phê duyệt tài liệu này lên Thư viện công khai?')) return;
    window.api.post(`/api/v1/admin/documents/${docId}/approve`)
      .then(res => {
        this.toast(res.message, 'success');
        this.loadAdminOverview();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  adminRejectDoc(docId) {
    const reason = prompt('Nhập lý do từ chối tài liệu:', 'Nội dung chưa phù hợp tiêu chuẩn học thuật.');
    if (!reason) return;

    window.api.post(`/api/v1/admin/documents/${docId}/reject`, { reason })
      .then(res => {
        this.toast(res.message, 'info');
        this.loadAdminOverview();
      })
      .catch(err => this.toast(err.message, 'error'));
  }

  adminToggleUser(userId) {
    window.api.post(`/api/v1/admin/users/${userId}/toggle-status`)
      .then(res => {
        this.toast(res.message, 'success');
        this.loadAdminUsers();
      })
      .catch(err => this.toast(err.message, 'error'));
  }
}

function escapeJsString(text) {
  if (!text) return '';
  return String(text)
    .replace(/\\/g, '\\\\')
    .replace(/'/g, "\\'")
    .replace(/"/g, '\\"')
    .replace(/\r?\n/g, ' ');
}

function escapeHtml(text) {
  if (!text) return '';
  return String(text)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

window.addEventListener('DOMContentLoaded', () => {
  window.app = new StudyMateApp();
});
