// (component only — Alpine is started by the loader: app.js or portal.js)

/**
 * Mosque Manager — web portal (decoupled SPA).
 * Consumes the /api/v1 Sanctum API. Bearer token kept in localStorage.
 */
function app() {
    const API = '/api/v1';
    const TOKEN_KEY = 'mm_token';

    // Embedded mode: the Blade admin app renders this component at /sms/{view}
    // and injects a session-minted token + the target view via window.MM_*.
    const EMBED = typeof window !== 'undefined' && !!window.MM_EMBED;

    return {
        embedded: EMBED,
        token: (typeof window !== 'undefined' && window.MM_TOKEN) || localStorage.getItem(TOKEN_KEY) || null,
        user: null,
        view: (typeof window !== 'undefined' && window.MM_VIEW) || 'dashboard',
        busy: false,
        error: '',
        mobileNav: false,
        loginForm: { email: '', password: '' },
        dash: null,
        viewData: null,
        // teacher: mark attendance
        mClasses: [], mClassId: '', mDate: '', mRoster: [], mMsg: '',
        // teacher: grade work
        gAssignments: [], gAssignmentId: '', gSubmissions: [], gMsg: '',
        // admin: add student
        nsForm: {}, nsClasses: [], nsMsg: '',
        // admin/accountant: collect fees
        cfList: [], cfStudents: [], cfMsg: '', afForm: {},
        // student: submit assignments
        saList: [], saMsg: '',
        // parent: children drill-in
        pcChildren: [], pcSel: null, pcTab: 'attendance', pcDetail: null,
        // admin: admissions
        adList: [], adMsg: '',
        // messaging
        msgData: {}, msgContacts: [], msgTo: '', msgBody: '', msgMsg: '',
        // admin: academics management
        acTab: 'classes', acList: [], acForm: {}, acMsg: '', acMeta: {},
        // admin: students list (search / paginate / edit / delete)
        stData: [], stMeta: {}, stQ: '', stEdit: null, stEditForm: {}, stClasses: [], stMsg: '',

        // ---- lifecycle ----
        async init() {
            window.portal = this; // for inline handlers in x-html output
            if (this.token) {
                try {
                    this.user = await this.api('/auth/me');
                    await this.go(this.embedded ? (window.MM_VIEW || 'dashboard') : this.initialView());
                } catch (e) {
                    this.clearSession();
                }
            }
        },

        // Deep-link: open the view named in the URL hash (e.g. /app#collect-fees),
        // falling back to the dashboard if it isn't valid for this role.
        initialView() {
            const h = (location.hash || '').replace(/^#/, '');
            const valid = (this.navItems || []).map(i => i.view);
            return valid.includes(h) ? h : 'dashboard';
        },

        // ---- auth ----
        async login() {
            this.error = ''; this.busy = true;
            try {
                const data = await this.api('/auth/login', {
                    method: 'POST', body: this.loginForm, auth: false,
                });
                this.token = data.token;
                localStorage.setItem(TOKEN_KEY, this.token);
                this.user = data.user;
                await this.go(this.initialView());
            } catch (e) {
                this.error = e.message || 'Login failed.';
            } finally {
                this.busy = false;
            }
        },

        async logout() {
            try { await this.api('/auth/logout', { method: 'POST' }); } catch (e) {}
            this.clearSession();
        },

        clearSession() {
            this.token = null; this.user = null; this.dash = null; this.viewData = null;
            this.view = 'dashboard'; this.loginForm = { email: '', password: '' };
            localStorage.removeItem(TOKEN_KEY);
        },

        // ---- api helper ----
        async _request(path, opts = {}) {
            const headers = { 'Accept': 'application/json' };
            if (opts.auth !== false && this.token) headers['Authorization'] = 'Bearer ' + this.token;
            if (opts.body) headers['Content-Type'] = 'application/json';

            const res = await fetch(API + path, {
                method: opts.method || 'GET',
                headers,
                body: opts.body ? JSON.stringify(opts.body) : undefined,
            });

            if (res.status === 401 && this.user) { this.clearSession(); throw new Error('Session expired.'); }

            let json = {};
            try { json = await res.json(); } catch (e) {}
            if (!res.ok || json.success === false) {
                throw new Error(json.message || ('Request failed (' + res.status + ')'));
            }
            return json;
        },
        async api(path, opts = {}) { return (await this._request(path, opts)).data; },
        async apiPaged(path, opts = {}) { const j = await this._request(path, opts); return { data: j.data || [], meta: j.meta || {} }; },

        // ---- role helpers ----
        get roles() { return (this.user && this.user.roles) || []; },
        has(role) { return this.roles.includes(role); },
        get isAdmin() { return this.has('Mosque Admin'); },
        get isTeacher() { return this.has('Teacher'); },
        get isAccountant() { return this.has('Accountant'); },
        get isStudent() { return this.has('Student'); },
        get isParent() { return this.has('Parent'); },
        get roleLabel() { return this.roles[0] || 'Member'; },

        get navItems() {
            const items = [{ view: 'dashboard', label: 'Dashboard', icon: '▚' }];
            if (this.isAdmin) items.push(
                { view: 'students', label: 'Students', icon: '☺' },
                { view: 'add-student', label: 'Add Student', icon: '＋' },
                { view: 'admissions', label: 'Admissions', icon: '🎓' },
                { view: 'academics', label: 'Academics', icon: '▤' },
            );
            if (this.isTeacher) items.push(
                { view: 'mark-attendance', label: 'Mark Attendance', icon: '✔' },
                { view: 'grade', label: 'Grade Work', icon: '✎' },
            );
            if (this.isStudent) items.push(
                { view: 'me-attendance', label: 'My Attendance', icon: '✔' },
                { view: 'me-results', label: 'My Results', icon: '★' },
                { view: 'me-timetable', label: 'My Timetable', icon: '⏱' },
                { view: 'me-assignments', label: 'My Assignments', icon: '✎' },
                { view: 'me-fees', label: 'My Fees', icon: '৳' },
            );
            if (this.isParent) items.push({ view: 'children', label: 'My Children', icon: '⚇' });
            if (this.isAccountant || this.isAdmin) items.push({ view: 'collect-fees', label: 'Collect Fees', icon: '৳' });
            items.push(
                { view: 'announcements', label: 'Announcements', icon: '📣' },
                { view: 'messages', label: 'Messages', icon: '✉' },
            );
            return items;
        },

        get viewTitle() {
            return (this.navItems.find(i => i.view === this.view) || {}).label || 'Dashboard';
        },

        // ---- navigation + loading ----
        async go(view) {
            this.view = view; this.mobileNav = false; this.error = ''; this.viewData = null;
            if (! this.embedded && window.history && window.history.replaceState) {
                window.history.replaceState(null, '', location.pathname + '#' + view);
            }
            this.busy = true;
            try {
                if (view === 'dashboard') this.dash = await this.api('/dashboard');
                else if (view === 'mark-attendance') await this.initMarkAttendance();
                else if (view === 'grade') await this.initGrade();
                else if (view === 'add-student') await this.initAddStudent();
                else if (view === 'collect-fees') await this.initCollectFees();
                else if (view === 'me-assignments') await this.initStudentAssignments();
                else if (view === 'children') await this.initChildren();
                else if (view === 'admissions') await this.initAdmissions();
                else if (view === 'messages') await this.initMessages();
                else if (view === 'academics') await this.initAcademics();
                else if (view === 'students') await this.initStudents();
                else this.viewData = await this.loadView(view);
            } catch (e) {
                this.error = e.message;
            } finally {
                this.busy = false;
            }
        },

        // ---- teacher: mark attendance ----
        today() { return new Date().toISOString().slice(0, 10); },
        statusBtn(opt) {
            return { present: 'border-emerald-500 bg-emerald-50 text-emerald-700',
                absent: 'border-rose-500 bg-rose-50 text-rose-700',
                late: 'border-amber-500 bg-amber-50 text-amber-700',
                leave: 'border-indigo-500 bg-indigo-50 text-indigo-700' }[opt];
        },
        async initMarkAttendance() {
            this.mClassId = ''; this.mRoster = []; this.mMsg = ''; this.mDate = this.today();
            this.mClasses = await this.api('/classes?per_page=100');
        },
        async loadRoster() {
            this.mMsg = '';
            if (!this.mClassId) { this.mRoster = []; return; }
            this.busy = true;
            try {
                const students = await this.api('/students?class_id=' + this.mClassId + '&per_page=100');
                this.mRoster = students.map(s => ({ id: s.id, name: s.name, status: 'present' }));
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        async submitAttendance() {
            this.mMsg = ''; this.error = ''; this.busy = true;
            try {
                const entries = this.mRoster.map(r => ({ student_id: r.id, status: r.status }));
                await this.api('/classes/' + this.mClassId + '/attendance', { method: 'POST', body: { date: this.mDate, entries } });
                this.mMsg = 'Attendance saved for ' + entries.length + ' student(s) on ' + this.mDate + '.';
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        // ---- teacher: grade work ----
        async initGrade() {
            this.gAssignmentId = ''; this.gSubmissions = []; this.gMsg = '';
            this.gAssignments = await this.api('/assignments?per_page=100');
        },
        async loadSubmissions() {
            this.gMsg = '';
            if (!this.gAssignmentId) { this.gSubmissions = []; return; }
            this.busy = true;
            try {
                const subs = await this.api('/assignments/' + this.gAssignmentId + '/submissions');
                this.gSubmissions = subs.map(s => ({ ...s, _marks: s.marks ?? '', _feedback: s.feedback ?? '' }));
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        async gradeSubmission(sub) {
            this.gMsg = ''; this.error = ''; this.busy = true;
            try {
                const res = await this.api('/submissions/' + sub.id + '/grade', {
                    method: 'POST', body: { marks: Number(sub._marks), feedback: sub._feedback },
                });
                sub.status = res.status; sub.marks = res.marks;
                this.gMsg = 'Graded ' + ((sub.student && sub.student.name) || ('#' + sub.student_id)) + '.';
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        loadView(view) {
            const map = {
                'me-attendance': () => this.api('/me/attendance'),
                'me-results': () => this.api('/me/results'),
                'me-timetable': () => this.api('/me/timetable'),
                'me-fees': () => this.api('/me/fees'),
                'fees-due': () => this.api('/fees/reports/due'),
                'announcements': () => this.api('/announcements'),
            };
            return (map[view] || (() => Promise.resolve(null)))();
        },

        // ---- admin: add student ----
        async initAddStudent() {
            this.nsMsg = '';
            this.nsForm = { name: '', registration_no: '', gender: '', education_class_id: '', guardian_name: '', phone: '', status: 'active' };
            this.nsClasses = await this.api('/classes?per_page=100');
        },
        async submitStudent() {
            this.nsMsg = ''; this.error = ''; this.busy = true;
            try {
                const body = {};
                Object.entries(this.nsForm).forEach(([k, v]) => { if (v !== '' && v != null) body[k] = v; });
                const s = await this.api('/students', { method: 'POST', body });
                this.nsMsg = 'Student “' + s.name + '” created.';
                this.nsForm = { name: '', registration_no: '', gender: '', education_class_id: '', guardian_name: '', phone: '', status: 'active' };
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        // ---- admin / accountant: collect fees ----
        async initCollectFees() {
            this.cfMsg = ''; this.afForm = { student_id: '', title: '', amount: '' };
            await this.refreshDue();
            this.cfStudents = await this.api('/students?per_page=100');
        },
        async refreshDue() {
            const due = await this.api('/fees/reports/due');
            this.cfList = (due.fees || []).map(f => ({ ...f, _pay: f.balance }));
        },
        async recordPayment(f) {
            this.cfMsg = ''; this.error = ''; this.busy = true;
            try {
                const r = await this.api('/student-fees/' + f.id + '/payments', { method: 'POST', body: { amount: Number(f._pay) } });
                this.cfMsg = 'Payment recorded · ' + r.receipt_no + ' · balance ' + this.money(r.balance);
                await this.refreshDue();
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        async assignFee() {
            this.cfMsg = ''; this.error = ''; this.busy = true;
            try {
                await this.api('/student-fees', { method: 'POST', body: {
                    student_id: Number(this.afForm.student_id), title: this.afForm.title, amount: Number(this.afForm.amount),
                } });
                this.cfMsg = 'Fee assigned.';
                this.afForm = { student_id: '', title: '', amount: '' };
                await this.refreshDue();
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        // ---- student: submit assignments ----
        async initStudentAssignments() {
            this.saMsg = '';
            const list = await this.api('/me/assignments');
            this.saList = list.map(a => ({ ...a, _content: '' }));
        },
        async submitAssignment(a) {
            this.saMsg = ''; this.error = ''; this.busy = true;
            try {
                const r = await this.api('/assignments/' + a.assignment.id + '/submit', { method: 'POST', body: { content: a._content } });
                a.submission_status = r.status;
                this.saMsg = 'Submitted “' + a.assignment.title + '”.';
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        // ---- parent: children drill-in ----
        async initChildren() {
            this.pcSel = null; this.pcTab = 'attendance'; this.pcDetail = null;
            this.pcChildren = await this.api('/me/children');
        },
        async selectChild(id) { this.pcSel = id; this.pcTab = 'attendance'; await this.loadChildDetail(); },
        async childTab(tab) { this.pcTab = tab; await this.loadChildDetail(); },
        async loadChildDetail() {
            this.busy = true;
            try { this.pcDetail = await this.api('/me/children/' + this.pcSel + '/' + this.pcTab); }
            catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        renderChildDetail() {
            const d = this.pcDetail;
            if (!d) return '';
            if (this.pcTab === 'attendance') return this.renderAttendance(d);
            if (this.pcTab === 'fees') return this.renderFees(d);
            if (this.pcTab === 'results') return this.renderResults(d);
            return '';
        },

        // ---- admin: admissions review ----
        async initAdmissions() {
            this.adMsg = '';
            this.adList = await this.api('/admissions?per_page=50');
        },
        async reviewAdmission(a, action) {
            this.adMsg = ''; this.error = ''; this.busy = true;
            try {
                await this.api('/admissions/' + a.id + '/' + action, { method: 'POST' });
                a.status = action === 'approve' ? 'approved' : (action === 'reject' ? 'rejected' : 'enrolled');
                this.adMsg = a.name + ' → ' + a.status + '.';
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        // ---- messaging ----
        async initMessages() {
            this.msgTo = ''; this.msgBody = ''; this.msgMsg = '';
            this.msgData = await this.api('/messages');
            const contacts = await this.api('/contacts');

            // Anyone who messaged us is a valid reply target even if they are
            // not a staff contact (students/parents) — merge them in so the
            // Reply button always selects a visible option.
            const seen = new Set(contacts.map(c => c.id));
            (this.msgData.messages || []).forEach(m => {
                if (m.from && m.from.id && !seen.has(m.from.id)) {
                    seen.add(m.from.id);
                    contacts.push({ id: m.from.id, name: m.from.name, roles: [] });
                }
            });
            this.msgContacts = contacts;
        },
        async sendMessage() {
            this.msgMsg = ''; this.error = '';
            const body = (this.msgBody || '').trim();
            if (!this.msgTo || !body) { this.error = 'Pick a recipient and write a message.'; return; }
            this.busy = true;
            try {
                await this.api('/messages', { method: 'POST', body: { recipient_id: Number(this.msgTo), body } });
                this.msgMsg = 'Message sent.'; this.msgBody = '';
                this.msgData = await this.api('/messages');
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        // ---- admin: academics management ----
        async initAcademics() { this.acTab = 'classes'; this.acForm = {}; this.acMsg = ''; await this.loadAc(1); },
        async acSwitch(tab) { this.acTab = tab; this.acForm = {}; this.acMsg = ''; await this.loadAc(1); },
        async loadAc(page) {
            this.busy = true;
            try {
                const p = await this.apiPaged('/' + this.acTab + '?per_page=10&page=' + (page || this.acMeta.current_page || 1));
                this.acList = p.data; this.acMeta = p.meta;
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        acGo(page) { if (page >= 1 && page <= (this.acMeta.last_page || 1)) this.loadAc(page); },
        async deleteAc(it) {
            if (!confirm('Delete this ' + this.acSingular() + '? This cannot be undone.')) return;
            this.acMsg = ''; this.error = ''; this.busy = true;
            try { await this.api('/' + this.acTab + '/' + it.id, { method: 'DELETE' }); this.acMsg = 'Deleted.'; await this.loadAc(); }
            catch (e) { this.error = e.message; } finally { this.busy = false; }
        },

        // ---- admin: students list (search / paginate / edit / delete) ----
        async initStudents() {
            this.stQ = ''; this.stEdit = null; this.stMsg = '';
            this.stClasses = await this.api('/classes?per_page=100');
            await this.loadStudents(1);
        },
        async loadStudents(page) {
            this.busy = true;
            try {
                const q = this.stQ ? '&q=' + encodeURIComponent(this.stQ) : '';
                const p = await this.apiPaged('/students?per_page=10&page=' + (page || this.stMeta.current_page || 1) + q);
                this.stData = p.data; this.stMeta = p.meta;
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        stSearch() { this.loadStudents(1); },
        stGo(page) { if (page >= 1 && page <= (this.stMeta.last_page || 1)) this.loadStudents(page); },
        startEdit(s) {
            this.stMsg = ''; this.stEdit = s.id;
            this.stEditForm = {
                name: s.name, registration_no: s.registration_no || '', phone: s.phone || '',
                email: s.email || '', education_class_id: (s.class && s.class.id) || '', status: s.status,
            };
        },
        cancelEdit() { this.stEdit = null; },
        async saveEdit() {
            this.error = ''; this.busy = true;
            try {
                const body = {};
                Object.entries(this.stEditForm).forEach(([k, v]) => { body[k] = v === '' ? null : v; });
                await this.api('/students/' + this.stEdit, { method: 'PUT', body });
                this.stMsg = 'Student updated.'; this.stEdit = null; await this.loadStudents();
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        async archiveStudent(s) {
            this.error = ''; this.busy = true;
            try { await this.api('/students/' + s.id + '/archive', { method: 'POST' }); this.stMsg = s.name + ' archived.'; await this.loadStudents(); }
            catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        async deleteStudent(s) {
            if (!confirm('Delete ' + s.name + '? This cannot be undone.')) return;
            this.error = ''; this.busy = true;
            try { await this.api('/students/' + s.id, { method: 'DELETE' }); this.stMsg = s.name + ' deleted.'; await this.loadStudents(); }
            catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        async createAc() {
            this.acMsg = ''; this.error = ''; this.busy = true;
            try {
                const body = {};
                Object.entries(this.acForm).forEach(([k, v]) => { if (v !== '' && v != null) body[k] = v; });
                await this.api('/' + this.acTab, { method: 'POST', body });
                this.acMsg = 'Added.'; this.acForm = {}; await this.loadAc();
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        acSingular() { return { classes: 'class', subjects: 'subject', teachers: 'teacher' }[this.acTab] || this.acTab; },
        acItemMeta(it) {
            if (this.acTab === 'classes') return [it.academic_year, (it.students_count != null ? it.students_count + ' students' : null)].filter(Boolean).join(' · ');
            if (this.acTab === 'subjects') return it.code || '';
            if (this.acTab === 'teachers') return it.specialization || '';
            return '';
        },

        // ---- render helpers ----
        money(n) { return '৳ ' + Number(n || 0).toLocaleString(); },
        esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;' }[c])); },

        card(label, value, sub, accent = 'text-slate-900') {
            return `<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-medium uppercase tracking-wide text-slate-400">${this.esc(label)}</div>
                <div class="mt-2 text-2xl font-bold ${accent}">${this.esc(value)}</div>
                ${sub ? `<div class="mt-0.5 text-xs text-slate-400">${this.esc(sub)}</div>` : ''}
            </div>`;
        },
        panel(title, inner) {
            return `<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-800 mb-3">${this.esc(title)}</h3>${inner}</div>`;
        },
        empty(msg) { return `<p class="text-sm text-slate-400 py-6 text-center">${this.esc(msg)}</p>`; },
        pill(text, cls) { return `<span class="inline-block rounded-full px-2 py-0.5 text-xs font-medium ${cls}">${this.esc(text)}</span>`; },
        statusPill(s) {
            const map = { paid:'bg-emerald-50 text-emerald-700', present:'bg-emerald-50 text-emerald-700',
                partial:'bg-amber-50 text-amber-700', pending:'bg-slate-100 text-slate-600',
                absent:'bg-rose-50 text-rose-700', late:'bg-amber-50 text-amber-700', leave:'bg-indigo-50 text-indigo-700',
                waived:'bg-slate-100 text-slate-500' };
            return this.pill(s, map[s] || 'bg-slate-100 text-slate-600');
        },

        renderDashboard() {
            const d = this.dash;
            if (!d) return '';
            const wide = inner => '<div class="col-span-2 lg:col-span-4">' + inner + '</div>';
            const row = (l, r) => `<div class="flex justify-between py-1.5 text-sm border-b border-slate-100 last:border-0">
                <span>${l}</span><span class="text-slate-500">${r}</span></div>`;

            if (d.role === 'admin') return [
                this.card('Students', d.students), this.card('Teachers', d.teachers),
                this.card('Classes', d.classes),
                this.card('Present today', (d.attendance_today && d.attendance_today.present) || 0, 'of ' + ((d.attendance_today && d.attendance_today.total) || 0) + ' marked'),
                this.card('Collected (month)', this.money(d.fees && d.fees.collected_this_month), null, 'text-emerald-600'),
                this.card('Outstanding', this.money(d.fees && d.fees.outstanding), null, 'text-rose-600'),
                this.card('Upcoming exams', d.upcoming_exams),
                this.card('Pending admissions', d.pending_admissions || 0, null, (d.pending_admissions ? 'text-amber-600' : 'text-slate-900')),
            ].join('');

            if (d.role === 'teacher') return [
                this.card('Assigned classes', (d.assigned_classes || []).length),
                this.card('Students', d.students || 0),
                this.card('Upcoming exams', d.upcoming_exams || 0),
                this.card('Pending grading', d.pending_grading, null, 'text-amber-600'),
                this.card('Unread messages', d.unread_messages || 0, null, (d.unread_messages ? 'text-brand-600' : 'text-slate-900')),
            ].join('')
                + wide(this.panel('Today’s attendance',
                    (d.today_attendance || []).map(c => row(this.esc(c.class), `${c.marked_today}/${c.roster} marked`)).join('') || this.empty('No classes')))
                + wide(this.panel('Awaiting grading',
                    (d.recent_submissions || []).map(s => row(this.esc(s.student), this.esc(s.assignment))).join('') || this.empty('Nothing waiting — all graded.')));

            if (d.role === 'student') return [
                this.card('Attendance', d.attendance_percentage + '%', null, 'text-emerald-600'),
                this.card('Upcoming exams', d.upcoming_exams),
                this.card('Pending assignments', d.pending_assignments, null, 'text-amber-600'),
                this.card('Fees due', this.money(d.fees_due), null, 'text-rose-600'),
                this.card('Unread messages', d.unread_messages || 0, null, (d.unread_messages ? 'text-brand-600' : 'text-slate-900')),
            ].join('')
                + wide(this.panel('Today’s classes',
                    (d.today_timetable || []).map(t => row(this.esc(t.subject || '—'), `${this.esc(t.start)}–${this.esc(t.end)}${t.room ? ' · ' + this.esc(t.room) : ''}`)).join('') || this.empty('No classes today.')))
                + wide(this.panel('Recent results',
                    (d.recent_results || []).map(r => row(this.esc(r.exam), `GPA ${r.gpa} · ${r.percentage}%`)).join('') || this.empty('No published results yet.')));

            if (d.role === 'parent') return [
                this.card('Children', d.children_count),
                this.card('Unread messages', d.unread_messages || 0, null, (d.unread_messages ? 'text-brand-600' : 'text-slate-900')),
            ].join('')
                + wide(this.panel('Children',
                    (d.children || []).map(c => row(this.esc(c.name),
                        `Attendance ${c.attendance_percentage}% · Due ${this.money(c.fees_due)}${c.pending_assignments ? ' · ' + c.pending_assignments + ' pending HW' : ''}`)).join('') || this.empty('No children')));

            return this.card('Role', d.role || 'member');
        },

        renderView() {
            const v = this.view, d = this.viewData;
            if (this.busy) return '';
            switch (v) {
                case 'students': return this.renderStudents(d);
                case 'me-attendance': return this.renderAttendance(d);
                case 'me-results': return this.renderResults(d);
                case 'me-timetable': return this.renderTimetable(d);
                case 'me-assignments': return this.renderAssignments(d);
                case 'me-fees': return this.renderFees(d);
                case 'children': return this.renderChildren(d);
                case 'fees-due': return this.renderFeesDue(d);
                case 'announcements': return this.renderAnnouncements(d);
                case 'messages': return this.renderMessages(d);
                default: return this.empty('Nothing here yet.');
            }
        },

        renderStudents(list) {
            if (!list || !list.length) return this.panel('Students', this.empty('No students.'));
            const rows = list.map(s => `<tr class="border-b border-slate-100 last:border-0">
                <td class="py-2 pr-3 font-medium text-slate-900">${this.esc(s.name)}</td>
                <td class="py-2 pr-3 text-slate-500">${this.esc(s.registration_no || '—')}</td>
                <td class="py-2 pr-3 text-slate-500">${this.esc((s.class && s.class.name) || '—')}</td>
                <td class="py-2">${this.statusPill(s.status)}</td></tr>`).join('');
            return this.panel('Students (' + list.length + ')',
                `<div class="overflow-x-auto"><table class="w-full text-sm">
                <thead class="text-xs uppercase text-slate-400 text-left"><tr><th class="py-2 pr-3">Name</th><th class="py-2 pr-3">Reg. no</th><th class="py-2 pr-3">Class</th><th>Status</th></tr></thead>
                <tbody>${rows}</tbody></table></div>`);
        },

        renderAttendance(d) {
            if (!d) return this.empty('No data.');
            const s = d.summary || {};
            const cards = `<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
                ${this.card('Attendance', (s.percentage ?? 0) + '%', null, 'text-emerald-600')}
                ${this.card('Present', s.present || 0)}${this.card('Absent', s.absent || 0)}
                ${this.card('Late', s.late || 0)}${this.card('Leave', s.leave || 0)}</div>`;
            const rows = (d.recent || []).map(r => `<div class="flex justify-between py-1.5 text-sm border-b border-slate-100 last:border-0">
                <span class="text-slate-600">${this.esc(r.date)}</span>${this.statusPill(r.status)}</div>`).join('');
            return cards + this.panel('Recent attendance', rows || this.empty('No records.'));
        },

        renderResults(list) {
            if (!list || !list.length) return this.panel('Results', this.empty('No published results yet.'));
            return list.map(ex => this.panel(ex.exam + (ex.session ? ' · ' + ex.session : ''),
                `<div class="flex gap-4 text-sm mb-3">
                    <span>GPA <b class="text-emerald-600">${ex.gpa}</b></span>
                    <span>Total ${ex.total_obtained}/${ex.total_full}</span>
                    <span>${ex.percentage}%</span></div>` +
                `<div class="overflow-x-auto"><table class="w-full text-sm"><tbody>` +
                (ex.subjects || []).map(su => `<tr class="border-b border-slate-100 last:border-0">
                    <td class="py-1.5 pr-3">${this.esc(su.subject)}</td>
                    <td class="py-1.5 pr-3 text-slate-500">${su.marks}/${su.total}</td>
                    <td class="py-1.5 text-right font-semibold">${this.esc(su.grade)}</td></tr>`).join('') +
                `</tbody></table></div>`)).join('<div class="h-4"></div>');
        },

        renderTimetable(list) {
            if (!list || !list.length) return this.panel('Timetable', this.empty('No timetable set.'));
            const rows = list.map(t => `<tr class="border-b border-slate-100 last:border-0">
                <td class="py-2 pr-3 capitalize font-medium">${this.esc(t.day)}</td>
                <td class="py-2 pr-3 text-slate-500">${this.esc(t.start_time)}–${this.esc(t.end_time)}</td>
                <td class="py-2 pr-3">${this.esc((t.subject && t.subject.name) || '—')}</td>
                <td class="py-2 text-slate-500">${this.esc(t.room || '')}</td></tr>`).join('');
            return this.panel('Timetable', `<div class="overflow-x-auto"><table class="w-full text-sm">
                <thead class="text-xs uppercase text-slate-400 text-left"><tr><th class="py-2 pr-3">Day</th><th class="py-2 pr-3">Time</th><th class="py-2 pr-3">Subject</th><th>Room</th></tr></thead>
                <tbody>${rows}</tbody></table></div>`);
        },

        renderAssignments(list) {
            if (!list || !list.length) return this.panel('Assignments', this.empty('No assignments.'));
            return this.panel('Assignments', list.map(a => {
                const as = a.assignment || {};
                return `<div class="py-2 border-b border-slate-100 last:border-0">
                    <div class="flex justify-between"><span class="font-medium text-slate-900">${this.esc(as.title)}</span>
                    ${this.statusPill(a.submission_status === 'not_submitted' ? 'pending' : a.submission_status)}</div>
                    <div class="text-xs text-slate-400">${as.due_at ? 'Due ' + this.esc(as.due_at.slice(0,10)) : ''} ${a.marks != null ? '· Marks ' + a.marks : ''}</div></div>`;
            }).join(''));
        },

        renderFees(d) {
            if (!d) return this.empty('No data.');
            const cards = `<div class="grid grid-cols-3 gap-3 mb-4">
                ${this.card('Total', this.money(d.total))}${this.card('Paid', this.money(d.paid), null, 'text-emerald-600')}
                ${this.card('Due', this.money(d.due), null, 'text-rose-600')}</div>`;
            const rows = (d.fees || []).map(f => `<tr class="border-b border-slate-100 last:border-0">
                <td class="py-2 pr-3">${this.esc(f.title)}</td>
                <td class="py-2 pr-3 text-slate-500">${this.money(f.amount)}</td>
                <td class="py-2 pr-3 text-slate-500">${this.money(f.balance)}</td>
                <td class="py-2">${this.statusPill(f.status)}</td></tr>`).join('');
            return cards + this.panel('Fee items', `<div class="overflow-x-auto"><table class="w-full text-sm">
                <thead class="text-xs uppercase text-slate-400 text-left"><tr><th class="py-2 pr-3">Fee</th><th class="py-2 pr-3">Amount</th><th class="py-2 pr-3">Balance</th><th>Status</th></tr></thead>
                <tbody>${rows}</tbody></table></div>` || this.empty('No fees.'));
        },

        renderChildren(list) {
            if (!list || !list.length) return this.panel('My Children', this.empty('No children linked.'));
            return this.panel('My Children', list.map(c => {
                const s = c.student || {};
                return `<div class="flex justify-between items-center py-2 border-b border-slate-100 last:border-0">
                    <div><div class="font-medium text-slate-900">${this.esc(s.name)}</div>
                    <div class="text-xs text-slate-400">${this.esc((s.class && s.class.name) || '')}</div></div>
                    <div class="text-sm text-slate-500 text-right">Attendance ${c.attendance_percentage}%<br>Due ${this.money(c.fees_due)}</div></div>`;
            }).join(''));
        },

        renderFeesDue(d) {
            if (!d) return this.empty('No data.');
            const rows = (d.fees || []).map(f => `<tr class="border-b border-slate-100 last:border-0">
                <td class="py-2 pr-3">${this.esc((f.student && f.student.name) || '—')}</td>
                <td class="py-2 pr-3">${this.esc(f.title)}</td>
                <td class="py-2 pr-3 text-rose-600">${this.money(f.balance)}</td>
                <td class="py-2">${this.statusPill(f.status)}</td></tr>`).join('');
            return this.card('Total outstanding', this.money(d.total_due), (d.count || 0) + ' fees', 'text-rose-600') +
                '<div class="mt-4">' + this.panel('Outstanding fees', `<div class="overflow-x-auto"><table class="w-full text-sm">
                <thead class="text-xs uppercase text-slate-400 text-left"><tr><th class="py-2 pr-3">Student</th><th class="py-2 pr-3">Fee</th><th class="py-2 pr-3">Balance</th><th>Status</th></tr></thead>
                <tbody>${rows}</tbody></table></div>` || this.empty('Nothing due.')) + '</div>';
        },

        renderAnnouncements(list) {
            if (!list || !list.length) return this.panel('Announcements', this.empty('No announcements.'));
            return list.map(a => this.panel(a.title,
                `<p class="text-sm text-slate-600 whitespace-pre-line">${this.esc(a.body)}</p>
                 <div class="mt-2 text-xs text-slate-400">${this.esc((a.published_at || '').slice(0,10))} · ${this.esc(a.type)}</div>`)).join('<div class="h-3"></div>');
        },

        renderMessages(d) {
            if (!d) return this.empty('No data.');
            const rows = (d.messages || []).map(m => `<div class="py-2 border-b border-slate-100 last:border-0">
                <div class="flex justify-between"><span class="font-medium text-slate-900">${this.esc(m.from && m.from.name)}</span>
                ${m.read ? '' : this.pill('new', 'bg-brand-50 text-brand-700')}</div>
                <div class="text-sm text-slate-600">${this.esc(m.body)}</div>
                <div class="text-xs text-slate-400">${this.esc((m.sent_at || '').slice(0,16).replace('T',' '))}</div></div>`).join('');
            return this.card('Unread', d.unread || 0, null, 'text-brand-600') +
                '<div class="mt-4">' + this.panel('Inbox', rows || this.empty('No messages.')) + '</div>';
        },
    };
}


window.app = app;
