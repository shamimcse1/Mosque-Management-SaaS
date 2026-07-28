@verbatim
<div x-data="app()" x-init="init()" x-cloak>

    <!-- ============ LOGIN ============ -->
    <template x-if="!user && !embedded">
        <div class="min-h-screen flex items-center justify-center p-4">
            <div class="w-full max-w-sm bg-white rounded-2xl shadow-lg p-8">
                <div class="text-center mb-6">
                    <div class="mx-auto h-12 w-12 rounded-xl bg-brand-600 text-white flex items-center justify-center text-xl font-bold">م</div>
                    <h1 class="mt-3 text-xl font-bold text-slate-900">Mosque Manager</h1>
                    <p class="text-sm text-slate-500">Sign in to your portal</p>
                </div>
                <form @submit.prevent="login()" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Email</label>
                        <input x-model="loginForm.email" type="email" required placeholder="admin@peace.test"
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Password</label>
                        <input x-model="loginForm.password" type="password" required placeholder="password"
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <p x-show="error" x-text="error" class="text-sm text-rose-600"></p>
                    <button type="submit" :disabled="busy"
                            class="w-full rounded-lg bg-brand-600 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">
                        <span x-text="busy ? 'Signing in…' : 'Sign in'"></span>
                    </button>
                </form>
                <p class="mt-4 text-center text-xs text-slate-400">Demo: admin@peace.test / password</p>
            </div>
        </div>
    </template>

    <!-- ============ APP SHELL ============ -->
    <template x-if="user">
        <div :class="embedded ? '' : 'min-h-screen flex flex-col lg:flex-row'">
            <!-- Sidebar (hidden when embedded inside the admin app at /sms) -->
            <aside x-show="!embedded" class="lg:w-64 bg-slate-900 text-slate-200 lg:min-h-screen">
                <div class="p-4 flex items-center justify-between lg:block">
                    <div class="flex items-center gap-2">
                        <div class="h-9 w-9 rounded-lg bg-brand-600 text-white flex items-center justify-center font-bold">م</div>
                        <div>
                            <div class="text-sm font-semibold text-white">Mosque Manager</div>
                            <div class="text-xs text-slate-400" x-text="roleLabel"></div>
                        </div>
                    </div>
                    <button @click="mobileNav=!mobileNav" class="lg:hidden text-slate-300">☰</button>
                </div>
                <nav class="px-2 pb-4 space-y-1" :class="mobileNav ? 'block' : 'hidden lg:block'">
                    <template x-for="item in navItems" :key="item.view">
                        <button @click="go(item.view)"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm flex items-center gap-2"
                            :class="view===item.view ? 'bg-brand-600 text-white' : 'text-slate-300 hover:bg-slate-800'">
                            <span x-text="item.icon"></span><span x-text="item.label"></span>
                        </button>
                    </template>
                    <button @click="logout()" class="w-full text-left px-3 py-2 rounded-lg text-sm text-rose-300 hover:bg-slate-800 flex items-center gap-2">
                        <span>⎋</span><span>Sign out</span>
                    </button>
                </nav>
            </aside>

            <!-- Main -->
            <main class="flex-1 p-4 sm:p-8">
                <!-- Embedded (/sms): full width like the other admin pages.
                     Standalone (/app): centered reading column. -->
                <div :class="embedded ? 'w-full' : 'max-w-5xl mx-auto'">
                    <header class="mb-6">
                        <h2 class="text-2xl font-bold text-slate-900" x-text="viewTitle"></h2>
                        <p class="text-sm text-slate-500" x-text="'Signed in as ' + user.name + ' · ' + user.email"></p>
                    </header>

                    <div x-show="busy" class="text-sm text-slate-400">Loading…</div>
                    <p x-show="error" x-text="error" class="text-sm text-rose-600 mb-4"></p>

                    <!-- DASHBOARD -->
                    <section x-show="view==='dashboard' && !busy" class="space-y-4">
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4" x-html="renderDashboard()"></div>
                    </section>

                    <!-- TEACHER · MARK ATTENDANCE -->
                    <section x-show="view==='mark-attendance' && !busy" class="space-y-4">
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="flex flex-wrap gap-4 items-end">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Class</label>
                                    <select x-model="mClassId" @change="loadRoster()" class="rounded-lg border-slate-300 text-sm">
                                        <option value="">Select class…</option>
                                        <template x-for="c in mClasses" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Date</label>
                                    <input type="date" x-model="mDate" class="rounded-lg border-slate-300 text-sm">
                                </div>
                            </div>
                            <p x-show="mMsg" x-text="mMsg" class="mt-3 text-sm text-emerald-600"></p>
                        </div>
                        <div x-show="mRoster.length" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div>
                                <template x-for="r in mRoster" :key="r.id">
                                    <div class="flex items-center justify-between py-2 border-b border-slate-100 last:border-0">
                                        <span class="text-sm font-medium text-slate-800" x-text="r.name"></span>
                                        <div class="flex gap-1">
                                            <template x-for="opt in ['present','absent','late','leave']" :key="opt">
                                                <button type="button" @click="r.status=opt" x-text="opt"
                                                    class="px-2.5 py-1 rounded-lg text-xs capitalize border"
                                                    :class="r.status===opt ? statusBtn(opt) : 'border-slate-200 text-slate-500 hover:bg-slate-50'"></button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <button @click="submitAttendance()" :disabled="busy"
                                class="mt-4 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">Save attendance</button>
                        </div>
                        <p x-show="mClassId && !mRoster.length" class="text-sm text-slate-400">No students in this class.</p>
                    </section>

                    <!-- TEACHER · GRADE WORK -->
                    <section x-show="view==='grade' && !busy" class="space-y-4">
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Assignment</label>
                            <select x-model="gAssignmentId" @change="loadSubmissions()" class="rounded-lg border-slate-300 text-sm w-full sm:w-96">
                                <option value="">Select assignment…</option>
                                <template x-for="a in gAssignments" :key="a.id"><option :value="a.id" x-text="a.title + ' (' + (a.submissions_count||0) + ')'"></option></template>
                            </select>
                            <p x-show="gMsg" x-text="gMsg" class="mt-3 text-sm text-emerald-600"></p>
                        </div>
                        <div x-show="gSubmissions.length" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
                            <template x-for="sub in gSubmissions" :key="sub.id">
                                <div class="border-b border-slate-100 last:border-0 pb-3">
                                    <div class="flex justify-between items-center">
                                        <span class="text-sm font-medium text-slate-800" x-text="(sub.student && sub.student.name) || ('Student #'+sub.student_id)"></span>
                                        <span class="text-xs" :class="sub.status==='graded' ? 'text-emerald-600' : 'text-amber-600'" x-text="sub.status"></span>
                                    </div>
                                    <p class="text-sm text-slate-500 mt-1" x-text="sub.content || '(file submission)'"></p>
                                    <div class="flex gap-2 mt-2 items-end">
                                        <div><label class="block text-xs text-slate-500 mb-1">Marks</label><input type="number" x-model="sub._marks" class="w-24 rounded-lg border-slate-300 text-sm"></div>
                                        <div class="flex-1"><label class="block text-xs text-slate-500 mb-1">Feedback</label><input type="text" x-model="sub._feedback" class="w-full rounded-lg border-slate-300 text-sm"></div>
                                        <button @click="gradeSubmission(sub)" :disabled="busy" class="rounded-lg bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-60">Save</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <p x-show="gAssignmentId && !gSubmissions.length" class="text-sm text-slate-400">No submissions yet.</p>
                    </section>

                    <!-- ADMIN · ADD STUDENT -->
                    <section x-show="view==='add-student' && !busy" class="max-w-2xl">
                        <form @submit.prevent="submitStudent()" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div><label class="block text-xs font-medium text-slate-600 mb-1">Full name *</label>
                                    <input x-model="nsForm.name" required class="w-full rounded-lg border-slate-300 text-sm"></div>
                                <div><label class="block text-xs font-medium text-slate-600 mb-1">Registration no</label>
                                    <input x-model="nsForm.registration_no" class="w-full rounded-lg border-slate-300 text-sm"></div>
                                <div><label class="block text-xs font-medium text-slate-600 mb-1">Gender</label>
                                    <select x-model="nsForm.gender" class="w-full rounded-lg border-slate-300 text-sm">
                                        <option value="">—</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
                                <div><label class="block text-xs font-medium text-slate-600 mb-1">Class</label>
                                    <select x-model="nsForm.education_class_id" class="w-full rounded-lg border-slate-300 text-sm">
                                        <option value="">—</option>
                                        <template x-for="c in nsClasses" :key="c.id"><option :value="c.id" x-text="c.name"></option></template></select></div>
                                <div><label class="block text-xs font-medium text-slate-600 mb-1">Guardian name</label>
                                    <input x-model="nsForm.guardian_name" class="w-full rounded-lg border-slate-300 text-sm"></div>
                                <div><label class="block text-xs font-medium text-slate-600 mb-1">Phone</label>
                                    <input x-model="nsForm.phone" class="w-full rounded-lg border-slate-300 text-sm"></div>
                            </div>
                            <p x-show="nsMsg" x-text="nsMsg" class="text-sm text-emerald-600"></p>
                            <button type="submit" :disabled="busy"
                                class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">Create student</button>
                        </form>
                    </section>

                    <!-- ADMIN / ACCOUNTANT · COLLECT FEES -->
                    <section x-show="view==='collect-fees' && !busy" class="space-y-4">
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h3 class="text-sm font-semibold text-slate-800 mb-3">Assign a fee</h3>
                            <form @submit.prevent="assignFee()" class="flex flex-wrap gap-3 items-end">
                                <div><label class="block text-xs text-slate-500 mb-1">Student</label>
                                    <select x-model="afForm.student_id" class="rounded-lg border-slate-300 text-sm">
                                        <option value="">Select…</option>
                                        <template x-for="s in cfStudents" :key="s.id"><option :value="s.id" x-text="s.name"></option></template></select></div>
                                <div><label class="block text-xs text-slate-500 mb-1">Title</label>
                                    <input x-model="afForm.title" placeholder="August Tuition" class="rounded-lg border-slate-300 text-sm"></div>
                                <div><label class="block text-xs text-slate-500 mb-1">Amount</label>
                                    <input x-model="afForm.amount" type="number" class="w-28 rounded-lg border-slate-300 text-sm"></div>
                                <button type="submit" :disabled="busy" class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-900 disabled:opacity-60">Assign</button>
                            </form>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h3 class="text-sm font-semibold text-slate-800 mb-1">Outstanding fees</h3>
                            <p x-show="cfMsg" x-text="cfMsg" class="mb-2 text-sm text-emerald-600"></p>
                            <p x-show="!cfList.length" class="text-sm text-slate-400 py-4">Nothing outstanding.</p>
                            <div>
                                <template x-for="f in cfList" :key="f.id">
                                    <div class="flex flex-wrap items-center justify-between gap-2 py-2 border-b border-slate-100 last:border-0">
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium text-slate-800" x-text="(f.student && f.student.name) || '—'"></div>
                                            <div class="text-xs text-slate-400"><span x-text="f.title"></span> · balance <span x-text="money(f.balance)"></span></div>
                                        </div>
                                        <div class="flex gap-2 items-end">
                                            <input x-model="f._pay" type="number" class="w-24 rounded-lg border-slate-300 text-sm">
                                            <button @click="recordPayment(f)" :disabled="busy" class="rounded-lg bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-60">Record</button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </section>

                    <!-- STUDENT · MY ASSIGNMENTS (submit) -->
                    <section x-show="view==='me-assignments' && !busy" class="space-y-3">
                        <p x-show="saMsg" x-text="saMsg" class="text-sm text-emerald-600"></p>
                        <p x-show="!saList.length" class="text-sm text-slate-400">No assignments.</p>
                        <template x-for="a in saList" :key="a.assignment.id">
                            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <div class="font-medium text-slate-900" x-text="a.assignment.title"></div>
                                        <div class="text-xs text-slate-400" x-text="a.assignment.due_at ? ('Due ' + a.assignment.due_at.slice(0,10)) : ''"></div>
                                    </div>
                                    <span class="text-xs capitalize" :class="a.submission_status==='not_submitted' ? 'text-amber-600' : 'text-emerald-600'" x-text="a.submission_status.replace('_',' ')"></span>
                                </div>
                                <p x-show="a.assignment.description" class="text-sm text-slate-600 mt-1" x-text="a.assignment.description"></p>
                                <div x-show="a.submission_status==='not_submitted'" class="mt-3 flex gap-2 items-end">
                                    <input x-model="a._content" placeholder="Type your answer…" class="flex-1 rounded-lg border-slate-300 text-sm">
                                    <button @click="submitAssignment(a)" :disabled="busy" class="rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">Submit</button>
                                </div>
                                <div x-show="a.marks != null" class="mt-2 text-sm text-slate-500">Marks: <b x-text="a.marks"></b></div>
                            </div>
                        </template>
                    </section>

                    <!-- PARENT · MY CHILDREN (drill-in) -->
                    <section x-show="view==='children' && !busy" class="space-y-4">
                        <div class="flex flex-wrap gap-2">
                            <template x-for="c in pcChildren" :key="c.student.id">
                                <button @click="selectChild(c.student.id)" class="rounded-lg px-3 py-2 text-sm border"
                                    :class="pcSel===c.student.id ? 'border-brand-600 bg-brand-50 text-brand-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'">
                                    <span x-text="c.student.name"></span>
                                </button>
                            </template>
                            <p x-show="!pcChildren.length" class="text-sm text-slate-400">No children linked.</p>
                        </div>
                        <div x-show="pcSel" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="flex gap-2 mb-4 border-b border-slate-100 pb-3">
                                <template x-for="tab in ['attendance','results','fees']" :key="tab">
                                    <button @click="childTab(tab)" class="px-3 py-1.5 rounded-lg text-sm capitalize"
                                        :class="pcTab===tab ? 'bg-brand-600 text-white' : 'text-slate-500 hover:bg-slate-50'" x-text="tab"></button>
                                </template>
                            </div>
                            <div x-html="renderChildDetail()"></div>
                        </div>
                    </section>

                    <!-- ADMIN · ADMISSIONS (review) -->
                    <section x-show="view==='admissions' && !busy" class="space-y-3">
                        <p x-show="adMsg" x-text="adMsg" class="text-sm text-emerald-600"></p>
                        <p x-show="!adList.length" class="text-sm text-slate-400">No applications.</p>
                        <template x-for="a in adList" :key="a.id">
                            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <div class="font-medium text-slate-900" x-text="a.name"></div>
                                        <div class="text-xs text-slate-400"><span x-text="a.application_no"></span> · Guardian <span x-text="a.guardian_name"></span> · <span x-text="a.guardian_phone"></span></div>
                                    </div>
                                    <span class="text-xs capitalize" :class="{ 'text-amber-600': a.status==='pending', 'text-emerald-600': a.status==='approved'||a.status==='enrolled', 'text-rose-600': a.status==='rejected' }" x-text="a.status"></span>
                                </div>
                                <div class="mt-3 flex gap-2">
                                    <button x-show="a.status==='pending'" @click="reviewAdmission(a,'approve')" :disabled="busy" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Approve</button>
                                    <button x-show="a.status==='approved'" @click="reviewAdmission(a,'enroll')" :disabled="busy" class="rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">Enroll as student</button>
                                    <button x-show="a.status==='pending' || a.status==='approved'" @click="reviewAdmission(a,'reject')" :disabled="busy" class="rounded-lg border border-rose-300 text-rose-600 px-3 py-1.5 text-xs font-semibold hover:bg-rose-50">Reject</button>
                                </div>
                            </div>
                        </template>
                    </section>

                    <!-- ADMIN · STUDENTS (search / paginate / edit / delete) -->
                    <section x-show="view==='students' && !busy" class="space-y-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <input x-model="stQ" @keydown.enter="stSearch()" placeholder="Search name / reg no / phone…" class="rounded-lg border-slate-300 text-sm w-full sm:w-72">
                            <button @click="stSearch()" class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-900">Search</button>
                            <span class="text-sm text-slate-400" x-text="(stMeta.total||0) + ' students'"></span>
                            <span x-show="stMsg" x-text="stMsg" class="text-sm text-emerald-600"></span>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                            <div class="overflow-x-auto"><table class="w-full text-sm">
                                <thead class="bg-slate-50 text-xs uppercase text-slate-400 text-left"><tr>
                                    <th class="px-4 py-2">Name</th><th class="px-4 py-2">Reg. no</th><th class="px-4 py-2">Class</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr></thead>
                                <tbody>
                                    <template x-for="s in stData" :key="s.id">
                                        <tr class="border-t border-slate-100">
                                            <td class="px-4 py-2 font-medium text-slate-900" x-text="s.name"></td>
                                            <td class="px-4 py-2 text-slate-500" x-text="s.registration_no || '—'"></td>
                                            <td class="px-4 py-2 text-slate-500" x-text="(s.class && s.class.name) || '—'"></td>
                                            <td class="px-4 py-2"><span class="inline-block rounded-full px-2 py-0.5 text-xs" :class="s.status==='active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'" x-text="s.status"></span></td>
                                            <td class="px-4 py-2 text-right whitespace-nowrap">
                                                <button @click="startEdit(s)" class="text-xs text-brand-600 hover:underline">Edit</button>
                                                <button x-show="s.status!=='archived'" @click="archiveStudent(s)" class="ml-2 text-xs text-amber-600 hover:underline">Archive</button>
                                                <button @click="deleteStudent(s)" class="ml-2 text-xs text-rose-600 hover:underline">Delete</button>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!stData.length"><tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">No students.</td></tr></template>
                                </tbody>
                            </table></div>
                            <div class="flex items-center justify-between px-4 py-3 border-t border-slate-100 text-sm">
                                <span class="text-slate-400" x-text="'Page ' + (stMeta.current_page||1) + ' of ' + (stMeta.last_page||1)"></span>
                                <div class="flex gap-2">
                                    <button @click="stGo((stMeta.current_page||1)-1)" :disabled="(stMeta.current_page||1)<=1" class="rounded-lg border border-slate-200 px-3 py-1.5 disabled:opacity-40">Prev</button>
                                    <button @click="stGo((stMeta.current_page||1)+1)" :disabled="(stMeta.current_page||1)>=(stMeta.last_page||1)" class="rounded-lg border border-slate-200 px-3 py-1.5 disabled:opacity-40">Next</button>
                                </div>
                            </div>
                        </div>
                        <div x-show="stEdit" class="rounded-2xl border border-brand-200 bg-white p-6 shadow-sm">
                            <h3 class="text-sm font-semibold text-slate-800 mb-3">Edit student</h3>
                            <form @submit.prevent="saveEdit()" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div><label class="block text-xs text-slate-500 mb-1">Name *</label><input x-model="stEditForm.name" required class="w-full rounded-lg border-slate-300 text-sm"></div>
                                <div><label class="block text-xs text-slate-500 mb-1">Registration no</label><input x-model="stEditForm.registration_no" class="w-full rounded-lg border-slate-300 text-sm"></div>
                                <div><label class="block text-xs text-slate-500 mb-1">Phone</label><input x-model="stEditForm.phone" class="w-full rounded-lg border-slate-300 text-sm"></div>
                                <div><label class="block text-xs text-slate-500 mb-1">Email</label><input x-model="stEditForm.email" type="email" class="w-full rounded-lg border-slate-300 text-sm"></div>
                                <div><label class="block text-xs text-slate-500 mb-1">Class</label><select x-model="stEditForm.education_class_id" class="w-full rounded-lg border-slate-300 text-sm"><option value="">—</option><template x-for="c in stClasses" :key="c.id"><option :value="c.id" x-text="c.name"></option></template></select></div>
                                <div><label class="block text-xs text-slate-500 mb-1">Status</label><select x-model="stEditForm.status" class="w-full rounded-lg border-slate-300 text-sm"><option value="active">active</option><option value="inactive">inactive</option><option value="graduated">graduated</option><option value="archived">archived</option></select></div>
                                <div class="sm:col-span-2 flex gap-2">
                                    <button type="submit" :disabled="busy" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">Save</button>
                                    <button type="button" @click="cancelEdit()" class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600">Cancel</button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- MESSAGES (compose + inbox + reply) -->
                    <section x-show="view==='messages' && !busy" class="space-y-4">
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h3 class="text-sm font-semibold text-slate-800 mb-3">New message</h3>
                            <form @submit.prevent="sendMessage()" class="space-y-3">
                                <select x-model="msgTo" class="rounded-lg border-slate-300 text-sm w-full sm:w-80">
                                    <option value="">Select recipient…</option>
                                    <template x-for="c in msgContacts" :key="c.id"><option :value="c.id" x-text="c.name + (c.roles && c.roles.length ? ' · ' + c.roles[0] : '')"></option></template>
                                </select>
                                <textarea x-model="msgBody" rows="2" placeholder="Write a message…" class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                                <div class="flex items-center gap-3">
                                    <button type="submit" :disabled="busy || !msgTo || !msgBody.trim()"
                                            class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60 disabled:cursor-not-allowed">Send</button>
                                    <span x-show="msgMsg" x-text="msgMsg" class="text-sm text-emerald-600"></span>
                                </div>
                            </form>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h3 class="text-sm font-semibold text-slate-800 mb-1">Inbox <span class="text-xs text-slate-400" x-text="'· ' + (msgData.unread||0) + ' unread'"></span></h3>
                            <p x-show="!(msgData.messages && msgData.messages.length)" class="text-sm text-slate-400 py-3">No messages.</p>
                            <template x-for="m in (msgData.messages||[])" :key="m.id">
                                <div class="py-2 border-b border-slate-100 last:border-0">
                                    <div class="flex justify-between">
                                        <span class="font-medium text-slate-900" x-text="m.from && m.from.name"></span>
                                        <button @click="msgTo = String(m.from.id)" class="text-xs text-brand-600 hover:underline">Reply</button>
                                    </div>
                                    <div class="text-sm text-slate-600" x-text="m.body"></div>
                                    <div class="text-xs text-slate-400" x-text="(m.sent_at||'').slice(0,16).replace('T',' ')"></div>
                                </div>
                            </template>
                        </div>
                    </section>

                    <!-- ADMIN · ACADEMICS (classes / subjects / teachers) -->
                    <section x-show="view==='academics' && !busy" class="space-y-4">
                        <div class="flex gap-2">
                            <template x-for="tab in ['classes','subjects','teachers']" :key="tab">
                                <button @click="acSwitch(tab)" class="px-3 py-1.5 rounded-lg text-sm capitalize"
                                    :class="acTab===tab ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'" x-text="tab"></button>
                            </template>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h3 class="text-sm font-semibold text-slate-800 mb-3">Add <span x-text="acSingular()"></span></h3>
                            <form @submit.prevent="createAc()" class="flex flex-wrap gap-3 items-end">
                                <div><label class="block text-xs text-slate-500 mb-1">Name *</label><input x-model="acForm.name" required class="rounded-lg border-slate-300 text-sm"></div>
                                <template x-if="acTab==='classes'">
                                    <div class="flex gap-3">
                                        <div><label class="block text-xs text-slate-500 mb-1">Academic year</label><input x-model="acForm.academic_year" class="w-28 rounded-lg border-slate-300 text-sm"></div>
                                        <div><label class="block text-xs text-slate-500 mb-1">Capacity</label><input x-model="acForm.capacity" type="number" class="w-24 rounded-lg border-slate-300 text-sm"></div>
                                    </div>
                                </template>
                                <template x-if="acTab==='subjects'">
                                    <div><label class="block text-xs text-slate-500 mb-1">Code</label><input x-model="acForm.code" class="w-28 rounded-lg border-slate-300 text-sm"></div>
                                </template>
                                <template x-if="acTab==='teachers'">
                                    <div class="flex gap-3">
                                        <div><label class="block text-xs text-slate-500 mb-1">Specialization</label><input x-model="acForm.specialization" class="rounded-lg border-slate-300 text-sm"></div>
                                        <div><label class="block text-xs text-slate-500 mb-1">Phone</label><input x-model="acForm.phone" class="w-32 rounded-lg border-slate-300 text-sm"></div>
                                    </div>
                                </template>
                                <button type="submit" :disabled="busy" class="rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">Add</button>
                                <span x-show="acMsg" x-text="acMsg" class="text-sm text-emerald-600"></span>
                            </form>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h3 class="text-sm font-semibold text-slate-800 mb-3 capitalize" x-text="acTab + ' (' + (acMeta.total||acList.length) + ')'"></h3>
                            <p x-show="!acList.length" class="text-sm text-slate-400 py-2">None yet.</p>
                            <template x-for="it in acList" :key="it.id">
                                <div class="flex justify-between items-center py-2 border-b border-slate-100 last:border-0 text-sm">
                                    <div><span class="font-medium text-slate-800" x-text="it.name"></span>
                                        <span class="text-slate-400 ml-2" x-text="acItemMeta(it)"></span></div>
                                    <button @click="deleteAc(it)" class="text-xs text-rose-600 hover:underline">Delete</button>
                                </div>
                            </template>
                            <div x-show="(acMeta.last_page||1) > 1" class="flex items-center justify-between pt-3 mt-2 border-t border-slate-100 text-sm">
                                <span class="text-slate-400" x-text="'Page ' + (acMeta.current_page||1) + ' of ' + (acMeta.last_page||1)"></span>
                                <div class="flex gap-2">
                                    <button @click="acGo((acMeta.current_page||1)-1)" :disabled="(acMeta.current_page||1)<=1" class="rounded-lg border border-slate-200 px-3 py-1.5 disabled:opacity-40">Prev</button>
                                    <button @click="acGo((acMeta.current_page||1)+1)" :disabled="(acMeta.current_page||1)>=(acMeta.last_page||1)" class="rounded-lg border border-slate-200 px-3 py-1.5 disabled:opacity-40">Next</button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- GENERIC READ VIEWS (string-rendered) -->
                    <section x-show="!['dashboard','mark-attendance','grade','add-student','collect-fees','me-assignments','children','admissions','messages','academics','students'].includes(view) && !busy" x-html="renderView()"></section>
                </div>
            </main>
        </div>
    </template>
</div>
@endverbatim
