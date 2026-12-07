import { useCallback, useEffect, useState } from 'react';
import { api } from './api.js';

const NAV = [
  ['dashboard', 'Overview', '▦'],
  ['files', 'Archived files', '▤'],
  ['boxes', 'Archive boxes', '▣'],
  ['retention', 'Retention rules', '◷'],
  ['requests', 'Retrieval requests', '↗'],
];

const OFFICE_OPTIONS = [
  'Municipal Administration Office',
  'Municipal Treasurer Office',
];


const blankFile = {
  title: '',
  year: new Date().getFullYear(),
  office: '',
  box_id: '',
  retention_period_id: '',
};

const blankBox = {
  box_code: '',
  shelf_location: '',
  description: '',
};

const blankRule = {
  record_type: '',
  retention_years: 5,
  description: '',
};

function Field({ label, children }) {
  return (
    <label className="field">
      <span>{label}</span>
      {children}
    </label>
  );
}

function Modal({ title, onClose, children }) {
  return (
    <div className="modal-backdrop" onMouseDown={onClose}>
      <section
        className="modal"
        onMouseDown={e => e.stopPropagation()}
      >
        <div className="modal-head">
          <h2>{title}</h2>
          <button
            className="icon-btn"
            onClick={onClose}
            type="button"
          >
            ×
          </button>
        </div>
        {children}
      </section>
    </div>
  );
}

function Empty({ text = 'No records found.' }) {
  return (
    <div className="empty">
      <div className="empty-icon">▤</div>
      <strong>{text}</strong>
      <span>Try another search or add a new record.</span>
    </div>
  );
}

function dateText(value) {
  if (!value) return '—';

  const d = new Date(String(value).replace(' ', 'T'));

  return Number.isNaN(d.getTime())
    ? value
    : d.toLocaleDateString();
}

export default function App() {
  const [user, setUser] = useState(null);

  const [login, setLogin] = useState({
    username: '',
    password: '',
  });

  const [loginBusy, setLoginBusy] = useState(false);
  const [page, setPage] = useState('dashboard');

  const [files, setFiles] = useState([]);
  const [searchResults, setSearchResults] = useState([]);
  const [boxes, setBoxes] = useState([]);
  const [rules, setRules] = useState([]);
  const [requests, setRequests] = useState([]);

  const [query, setQuery] = useState('');
  const [yearFilter, setYearFilter] = useState('');

  // Refresh search results after adding or editing a file.
  const [searchRefresh, setSearchRefresh] = useState(0);

  const [modal, setModal] = useState('');
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({});

  const [requestReason, setRequestReason] = useState('');
  const [requestFile, setRequestFile] = useState(null);

  const [notice, setNotice] = useState({
    type: '',
    text: '',
  });

  const [busy, setBusy] = useState(false);

  const isOfficer = user?.role === 'Records Officer';

  const flash = (text, type = 'success') => {
    setNotice({ text, type });

    window.setTimeout(() => {
      setNotice({ text: '', type: '' });
    }, 4000);
  };

  // CHECK LOGIN SESSION
  const loadUser = useCallback(async () => {
    try {
      const result = await api.get('auth.php');
      setUser(result.user || null);
    } catch (error) {
      console.error('Authentication error:', error);
      setUser(null);
    }
  }, []);

  useEffect(() => {
    loadUser();
  }, [loadUser]);

  // LOAD DATABASE RECORDS
  const loadData = useCallback(async () => {
    if (!user) return;

    setBusy(true);

    try {
      const [fileResult, requestResult] = await Promise.all([
        api.get('files.php'),
        api.get('retrieval_requests.php'),
      ]);

      setFiles(fileResult.data || []);
      setRequests(requestResult.data || []);

      if (user.role === 'Records Officer') {
        const [boxResult, retentionResult] = await Promise.all([
          api.get('boxes.php'),
          api.get('retention_periods.php'),
        ]);

        setBoxes(boxResult.data || []);
        setRules(retentionResult.data || []);
      } else {
        setBoxes([]);
        setRules([]);
      }
    } catch (error) {
      console.error('Dashboard loading error:', error);
      flash(error.message || 'Unable to load records.', 'error');
    } finally {
      setBusy(false);
    }
  }, [user]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  // SEARCH FILES THROUGH PHP API
  useEffect(() => {
    if (!user) {
      setSearchResults([]);
      return;
    }

    let active = true;

    async function searchFiles() {
      try {
        const params = new URLSearchParams();

        if (query.trim()) {
          params.set('q', query.trim());
        }

        if (yearFilter) {
          params.set('year', yearFilter);
        }

        const result = await api.get(
          `files.php?${params.toString()}`
        );

        if (active) {
          setSearchResults(result.data || []);
        }
      } catch (error) {
        if (active) {
          console.error('Search error:', error);
          setSearchResults([]);
          flash(error.message || 'Unable to search files.', 'error');
        }
      }
    }

    searchFiles();

    return () => {
      active = false;
    };
  }, [user, query, yearFilter, searchRefresh]);

  // LOGIN
  async function signIn(e) {
    e.preventDefault();
    setLoginBusy(true);

    try {
      const result = await api.post('auth.php', {
        action: 'login',
        ...login,
      });

      if (!result.user) {
        throw new Error('Login response did not contain a user.');
      }

      setUser(result.user);

      setLogin({
        username: '',
        password: '',
      });

      setPage('dashboard');

      flash('Welcome back. You are signed in.');
    } catch (error) {
      flash(error.message, 'error');
    } finally {
      setLoginBusy(false);
    }
  }

  // LOGOUT
  async function signOut() {
    try {
      await api.post('auth.php', {
        action: 'logout',
      });
    } catch (error) {
      console.error('Logout error:', error);
    }

    setUser(null);
    setFiles([]);
    setSearchResults([]);
    setBoxes([]);
    setRules([]);
    setRequests([]);
    setQuery('');
    setYearFilter('');
    setSearchRefresh(0);
    setPage('dashboard');
  }

  // SEARCH RESULTS
  const filteredFiles = searchResults;

  // NEWEST FILES FOR DASHBOARD
  const recentFiles = [...files]
    .sort((a, b) => Number(b.id) - Number(a.id))
    .slice(0, 5);

  // RETENTION REVIEW
  const dueFiles = files.filter(f =>
    f.disposal_year &&
    Number(f.disposal_year) <= new Date().getFullYear()
  );

  const pendingRequests = requests.filter(
    r => r.status === 'Pending'
  ).length;

  // OPEN ADD OR EDIT FORM
  function openForm(type, record = null) {
    setEditing(record);
    setModal(type);

    if (type === 'file') {
      setForm(record ? {
        title: record.title,
        year: record.year,
        office: record.office,
        box_id: record.box_id,
        retention_period_id: record.retention_period_id,
      } : { ...blankFile });
    }

    if (type === 'box') {
      setForm(record ? {
        box_code: record.box_code,
        shelf_location: record.shelf_location,
        description: record.description || '',
      } : { ...blankBox });
    }

    if (type === 'rule') {
      setForm(record ? {
        record_type: record.record_type,
        retention_years: record.retention_years,
        description: record.description || '',
      } : { ...blankRule });
    }
  }

  // SAVE FILE, BOX, OR RETENTION RULE
  async function saveRecord(e) {
    e.preventDefault();

    const path = modal === 'file'
      ? 'files.php'
      : modal === 'box'
        ? 'boxes.php'
        : 'retention_periods.php';

    let body = { ...form };

    if (modal === 'file') {
      body = {
        ...form,
        year: Number(form.year),
        box_id: Number(form.box_id),
        retention_period_id: Number(form.retention_period_id),
      };
    }

    if (modal === 'rule') {
      body = {
        ...form,
        retention_years: Number(form.retention_years),
      };
    }

    try {
      if (editing) {
        await api.put(`${path}?id=${editing.id}`, body);
      } else {
        await api.post(path, body);
      }

      setModal('');
      setEditing(null);
      setForm({});

      flash(
        editing
          ? 'Record updated successfully.'
          : 'Record added successfully.'
      );

      await loadData();

      // Refresh search results after saving.
      if (modal === 'file') {
        setSearchRefresh(value => value + 1);
      }
    } catch (error) {
      console.error('Save error:', error);
      flash(error.message || 'Unable to save record.', 'error');
    }
  }

  // DELETE RECORD
  async function deleteRecord(type, record) {
    const label = type === 'file'
      ? record.title
      : type === 'box'
        ? record.box_code
        : record.record_type;

    if (!window.confirm(`Delete "${label}"? This cannot be undone.`)) {
      return;
    }

    const path = type === 'file'
      ? 'files.php'
      : type === 'box'
        ? 'boxes.php'
        : 'retention_periods.php';

    try {
      await api.del(`${path}?id=${record.id}`);

      flash('Record deleted successfully.');
      await loadData();

      if (type === 'file') {
        setSearchRefresh(value => value + 1);
      }
    } catch (error) {
      console.error('Delete error:', error);
      flash(error.message || 'Unable to delete record.', 'error');
    }
  }

  // SUBMIT RETRIEVAL REQUEST
  async function submitRetrieval(e) {
    e.preventDefault();

    if (!requestFile || !requestReason.trim()) {
      flash('Please enter a reason for retrieval.', 'error');
      return;
    }

    try {
      await api.post('retrieval_requests.php', {
        file_id: requestFile.id,
        request_reason: requestReason,
      });

      setModal('');
      setRequestFile(null);
      setRequestReason('');

      flash('Retrieval request submitted successfully.');
      await loadData();
    } catch (error) {
      console.error('Retrieval request error:', error);
      flash(error.message, 'error');
    }
  }

  // UPDATE REQUEST STATUS
  async function changeRequestStatus(id, status) {
    try {
      await api.put(
        `retrieval_requests.php?id=${id}`,
        { status }
      );

      flash(`Request marked as ${status.toLowerCase()}.`);
      await loadData();
    } catch (error) {
      console.error('Request status error:', error);
      flash(error.message, 'error');
    }
  }

  // LOGIN SCREEN
  if (!user) {
    return (
      <div className="login-shell">
        <div className="login-art">
          <div className="brand-mark">A</div>

          <div className="login-art-copy">
            <span className="eyebrow">
              MUNICIPAL RECORDS MANAGEMENT
            </span>

            <h1>Every record has a place.</h1>

            <p>
              Keep your archives organized, searchable, and ready
              when your office needs them.
            </p>
          </div>

          <div className="login-bottom">
            ARKIBOLUMINA <span>•</span> RECORDS ARCHIVE BOXES
          </div>
        </div>

        <div className="login-panel">
          <form className="login-form" onSubmit={signIn}>
            <div className="brand-mark small">A</div>

            <span className="eyebrow">WELCOME BACK</span>

            <h2>Sign in to ArkiboLumina</h2>

            <p className="muted">
              Enter your account details to continue.
            </p>

            <Field label="Username">
              <input
                value={login.username}
                onChange={e =>
                  setLogin({
                    ...login,
                    username: e.target.value,
                  })
                }
                placeholder="Your username"
                autoComplete="username"
                required
              />
            </Field>

            <Field label="Password">
              <input
                type="password"
                value={login.password}
                onChange={e =>
                  setLogin({
                    ...login,
                    password: e.target.value,
                  })
                }
                placeholder="Your password"
                autoComplete="current-password"
                required
              />
            </Field>

            <button
              className="primary full"
              type="submit"
              disabled={loginBusy}
            >
              {loginBusy ? 'Signing in…' : 'Sign in'}
              <span>→</span>
            </button>

            <div className="demo-accounts">
              <div className="demo-heading">
                <div>
                  <b>Demo Accounts</b>
                  <p>Use these accounts for system testing.</p>
                </div>

                <span className="demo-label">
                  TEST ACCESS
                </span>
              </div>

              <div className="demo-account">
                <div className="demo-account-icon admin-icon">
                  A
                </div>

                <div className="demo-account-info">
                  <b>Records Officer</b>
                  <span>Username: admin</span>
                  <span>Password: Admin@123</span>
                </div>

                <span className="demo-role admin-role">
                  ADMIN
                </span>
              </div>

              <div className="demo-account">
                <div className="demo-account-icon staff-icon">
                  M
                </div>

                <div className="demo-account-info">
                  <b>Maria Santos</b>
                  <span>Username: maria</span>
                  <span>Password: Maria@123</span>
                </div>

                <span className="demo-role staff-role">
                  STAFF
                </span>
              </div>

              <div className="demo-account">
                <div className="demo-account-icon staff-icon">
                  J
                </div>

                <div className="demo-account-info">
                  <b>Juan Dela Cruz</b>
                  <span>Username: juan</span>
                  <span>Password: Juan@123</span>
                </div>

                <span className="demo-role staff-role">
                  STAFF
                </span>
              </div>
            </div>

            <p className="login-help">
              Need access? Please contact your Records Officer.
            </p>
          </form>
        </div>

        {notice.text && (
          <div className={`toast ${notice.type}`}>
            {notice.text}
          </div>
        )}
      </div>
    );
  }

  // MAIN APPLICATION
  return (
    <div className="app-shell">
      <aside className="sidebar">
        <div className="brand">
          <div className="brand-mark">A</div>

          <div>
            <b>ArkiboLumina</b>
            <small>RECORDS ARCHIVE SYSTEM</small>
          </div>
        </div>

        <div className="nav-label">WORKSPACE</div>

        <nav>
          {NAV
            .filter(([key]) =>
              isOfficer ||
              ['dashboard', 'files', 'requests'].includes(key)
            )
            .map(([key, label, icon]) => (
              <button
                key={key}
                className={`nav-link ${
                  page === key ? 'active' : ''
                }`}
                onClick={() => setPage(key)}
              >
                <span className="nav-icon">{icon}</span>
                {label}

                {key === 'requests' && pendingRequests > 0 && (
                  <i className="nav-count">
                    {pendingRequests}
                  </i>
                )}
              </button>
            ))}
        </nav>

        <div className="sidebar-note">
          <div className="note-icon">✦</div>
          <b>Keep records in order.</b>
          <p>
            Good records today make a clearer tomorrow.
          </p>
        </div>

        <div className="profile">
          <div className="avatar">
            {(user.name || 'U').slice(0, 1).toUpperCase()}
          </div>

          <div className="profile-info">
            <b>{user.name}</b>
            <small>{user.role}</small>
          </div>

          <button
            className="logout"
            onClick={signOut}
            title="Sign out"
          >
            ↪
          </button>
        </div>
      </aside>

      <main className="main-area">
        <header className="topbar">
          <div>
            <span className="eyebrow">
              ARKIBOLUMINA / {page.toUpperCase()}
            </span>

            <h1>
              {NAV.find(n => n[0] === page)?.[1] || 'Overview'}
            </h1>
          </div>

          <div className="topbar-right">
            <span className="status-dot"></span>
            <span>System ready</span>

            <div className="top-avatar">
              {(user.name || 'U').slice(0, 1).toUpperCase()}
            </div>
          </div>
        </header>

        {notice.text && (
          <div className={`alert ${notice.type}`}>
            {notice.text}

            <button
              onClick={() => setNotice({
                text: '',
                type: '',
              })}
            >
              ×
            </button>
          </div>
        )}

        {busy && (
          <div className="loading-line">
            <span />
          </div>
        )}

        {/* DASHBOARD */}
        {page === 'dashboard' && (
          <section className="page-content">
            <div className="welcome-card">
              <div>
                <span className="eyebrow light">
                  YOUR ARCHIVE AT A GLANCE
                </span>

                <h2>
                  Welcome, {user.name?.split(' ')[0] || 'there'}.
                </h2>

                <p>
                  Here's what's happening with your records today.
                </p>
              </div>

              <div className="welcome-decoration">A</div>
            </div>

            <div className="stat-grid">
              <Stat
                label="Archived files"
                value={files.length}
                icon="▤"
                tone="blue"
                detail="Records in the system"
              />

              {isOfficer && (
                <Stat
                  label="Archive boxes"
                  value={boxes.length}
                  icon="▣"
                  tone="gold"
                  detail="Registered storage boxes"
                />
              )}

              {isOfficer && (
                <Stat
                  label="Retention rules"
                  value={rules.length}
                  icon="◷"
                  tone="green"
                  detail="Configured record types"
                />
              )}

              <Stat
                label="Pending requests"
                value={pendingRequests}
                icon="↗"
                tone="violet"
                detail="Waiting for review"
              />
            </div>

            {isOfficer && (
              <div className="section-card">
                <div className="section-heading">
                  <div>
                    <h3>Retention review</h3>
                    <p>
                      Records whose calculated retention year has arrived
                    </p>
                  </div>

                  <button
                    className="text-button"
                    onClick={() => setPage('files')}
                  >
                    View files →
                  </button>
                </div>

                {dueFiles.length ? (
                  <div className="mini-list">
                    {dueFiles.slice(0, 5).map(f => (
                      <div className="mini-row" key={f.id}>
                        <div className="file-symbol">▤</div>

                        <div className="mini-main">
                          <b>{f.title}</b>
                          <small>
                            {f.office} · {f.box_code}
                          </small>
                        </div>

                        <span className="pill warning">
                          Review {f.disposal_year}
                        </span>
                      </div>
                    ))}
                  </div>
                ) : (
                  <Empty text="No files currently flagged for retention review." />
                )}

                <p className="footnote">
                  Retention candidates require review against the official
                  records retention schedule. This system does not
                  automatically dispose of records.
                </p>
              </div>
            )}

            <div className="section-card">
              <div className="section-heading">
                <div>
                  <h3>Recently added files</h3>
                  <p>Latest records in your accessible archive</p>
                </div>

                <button
                  className="text-button"
                  onClick={() => setPage('files')}
                >
                  Browse archive →
                </button>
              </div>

              <FileTable
                rows={recentFiles}
                officer={isOfficer}
                readOnly
                onRequest={f => {
                  setRequestFile(f);
                  setModal('request');
                }}
              />
            </div>
          </section>
        )}

        {/* FILES */}
        {page === 'files' && (
          <section className="page-content">
            <div className="page-intro">
              <div>
                <h2>Archived documents</h2>
                <p>
                  Search records by title, office, box code, or shelf location.
                </p>
              </div>

              {isOfficer && (
                <button
                  className="primary"
                  onClick={() => openForm('file')}
                >
                  ＋ Add file
                </button>
              )}
            </div>

            <div className="toolbar">
              <div className="search-box">
                <span>⌕</span>

                <input
                  value={query}
                  onChange={e => setQuery(e.target.value)}
                  placeholder="Search title, box, shelf, office…"
                />
              </div>

              <select
                value={yearFilter}
                onChange={e => setYearFilter(e.target.value)}
              >
                <option value="">All years</option>

                {[...new Set(files.map(f => String(f.year)))]
                  .sort()
                  .reverse()
                  .map(y => (
                    <option key={y} value={y}>
                      {y}
                    </option>
                  ))}
              </select>

              <span className="result-count">
                {filteredFiles.length} records
              </span>
            </div>

            <div className="section-card table-card">
              <FileTable
                rows={filteredFiles}
                officer={isOfficer}
                onEdit={f => openForm('file', f)}
                onDelete={f => deleteRecord('file', f)}
                onRequest={f => {
                  setRequestFile(f);
                  setModal('request');
                }}
              />
            </div>
          </section>
        )}

        {/* BOXES */}
        {page === 'boxes' && isOfficer && (
          <section className="page-content">
            <div className="page-intro">
              <div>
                <h2>Archive storage boxes</h2>
                <p>
                  Manage box codes and physical shelf locations.
                </p>
              </div>

              <button
                className="primary"
                onClick={() => openForm('box')}
              >
                ＋ Add box
              </button>
            </div>

            <div className="box-grid">
              {boxes.map(b => (
                <article className="box-card" key={b.id}>
                  <div className="box-card-top">
                    <div className="box-icon">▣</div>
                    <span className="pill neutral">
                      BOX #{b.id}
                    </span>
                  </div>

                  <h3>{b.box_code}</h3>

                  <p className="location">
                    ⌖ {b.shelf_location}
                  </p>

                  <p className="box-description">
                    {b.description || 'No description provided.'}
                  </p>

                  <div className="card-actions">
                    <button
                      className="subtle-btn"
                      onClick={() => openForm('box', b)}
                    >
                      Edit
                    </button>

                    <button
                      className="subtle-btn danger-text"
                      onClick={() => deleteRecord('box', b)}
                    >
                      Delete
                    </button>
                  </div>
                </article>
              ))}
            </div>

            {!boxes.length && (
              <div className="section-card">
                <Empty text="No archive boxes added yet." />
              </div>
            )}
          </section>
        )}

        {/* RETENTION */}
        {page === 'retention' && isOfficer && (
          <section className="page-content">
            <div className="page-intro">
              <div>
                <h2>Retention schedule</h2>
                <p>
                  Set how long each type of record must be retained.
                </p>
              </div>

              <button
                className="primary"
                onClick={() => openForm('rule')}
              >
                ＋ Add rule
              </button>
            </div>

            <div className="rule-grid">
              {rules.map(r => (
                <article className="rule-card" key={r.id}>
                  <div className="rule-top">
                    <span className="rule-icon">◷</span>

                    <span className="pill neutral">
                      {Number(r.retention_years) === 0
                        ? 'Permanent'
                        : `${r.retention_years} years`}
                    </span>
                  </div>

                  <h3>{r.record_type}</h3>

                  <p>
                    {r.description || 'No description provided.'}
                  </p>

                  <div className="card-actions">
                    <button
                      className="subtle-btn"
                      onClick={() => openForm('rule', r)}
                    >
                      Edit
                    </button>

                    <button
                      className="subtle-btn danger-text"
                      onClick={() => deleteRecord('rule', r)}
                    >
                      Delete
                    </button>
                  </div>
                </article>
              ))}
            </div>

            {!rules.length && (
              <div className="section-card">
                <Empty text="No retention rules configured." />
              </div>
            )}
          </section>
        )}

        {/* REQUESTS */}
        {page === 'requests' && (
          <section className="page-content">
            <div className="page-intro">
              <div>
                <h2>
                  {isOfficer
                    ? 'Retrieval queue'
                    : 'My retrieval requests'}
                </h2>

                <p>
                  {isOfficer
                    ? 'Review and update requests submitted by office staff.'
                    : 'Track the status of your archived document requests.'}
                </p>
              </div>
            </div>

            <div className="section-card table-card">
              <RequestTable
                rows={requests}
                officer={isOfficer}
                onStatus={changeRequestStatus}
              />
            </div>
          </section>
        )}
      </main>

      {/* ADD OR EDIT FILE */}
      {modal === 'file' && (
        <Modal
          title={editing ? 'Edit archived file' : 'Add archived file'}
          onClose={() => setModal('')}
        >
          <form className="form-grid" onSubmit={saveRecord}>
            <Field label="Document title">
              <input
                required
                maxLength="200"
                value={form.title || ''}
                onChange={e => setForm({
                  ...form,
                  title: e.target.value,
                })}
                placeholder="e.g. Annual Budget Report"
              />
            </Field>

            <Field label="Record year">
              <input
                required
                type="number"
                min="1900"
                max="9999"
                value={form.year || ''}
                onChange={e => setForm({
                  ...form,
                  year: e.target.value,
                })}
              />
            </Field>

            <Field label="Assign to Office / Department">
              <select
                required
                value={form.office || ''}
                onChange={e => setForm({
                  ...form,
                  office: e.target.value,
                })}
              >
                <option value="">Choose an office</option>

                {form.office &&
                  !OFFICE_OPTIONS.includes(form.office) && (
                    <option value={form.office}>
                      {form.office}
                    </option>
                  )}

                {OFFICE_OPTIONS.map(office => (
                  <option key={office} value={office}>
                    {office}
                  </option>
                ))}
              </select>
            </Field>

            <Field label="Archive box">
              <select
                required
                value={form.box_id || ''}
                onChange={e => setForm({
                  ...form,
                  box_id: e.target.value,
                })}
              >
                <option value="">Choose a box</option>

                {boxes.map(b => (
                  <option value={b.id} key={b.id}>
                    {b.box_code} — {b.shelf_location}
                  </option>
                ))}
              </select>
            </Field>

            <Field label="Retention category">
              <select
                required
                value={form.retention_period_id || ''}
                onChange={e => setForm({
                  ...form,
                  retention_period_id: e.target.value,
                })}
              >
                <option value="">Choose a retention rule</option>

                {rules.map(r => (
                  <option value={r.id} key={r.id}>
                    {r.record_type} (
                    {Number(r.retention_years) === 0
                      ? 'Permanent'
                      : `${r.retention_years} years`}
                    )
                  </option>
                ))}
              </select>
            </Field>

            <div className="form-actions">
              <button
                type="button"
                className="secondary"
                onClick={() => setModal('')}
              >
                Cancel
              </button>

              <button className="primary" disabled={busy}>
                Save file
              </button>
            </div>
          </form>
        </Modal>
      )}

      {/* ADD OR EDIT BOX */}
      {modal === 'box' && (
        <Modal
          title={editing ? 'Edit archive box' : 'Add archive box'}
          onClose={() => setModal('')}
        >
          <form className="form-grid" onSubmit={saveRecord}>
            <Field label="Box code">
              <input
                required
                value={form.box_code || ''}
                onChange={e => setForm({
                  ...form,
                  box_code: e.target.value,
                })}
                placeholder="e.g. BOX-2026-001"
              />
            </Field>

            <Field label="Shelf location">
              <input
                required
                value={form.shelf_location || ''}
                onChange={e => setForm({
                  ...form,
                  shelf_location: e.target.value,
                })}
                placeholder="e.g. Shelf A — Rack 1"
              />
            </Field>

            <Field label="Description">
              <textarea
                rows="3"
                value={form.description || ''}
                onChange={e => setForm({
                  ...form,
                  description: e.target.value,
                })}
                placeholder="Brief description of the box"
              />
            </Field>

            <div className="form-actions">
              <button
                type="button"
                className="secondary"
                onClick={() => setModal('')}
              >
                Cancel
              </button>

              <button className="primary" disabled={busy}>
                Save box
              </button>
            </div>
          </form>
        </Modal>
      )}

      {/* ADD OR EDIT RETENTION RULE */}
      {modal === 'rule' && (
        <Modal
          title={editing ? 'Edit retention rule' : 'Add retention rule'}
          onClose={() => setModal('')}
        >
          <form className="form-grid" onSubmit={saveRecord}>
            <Field label="Record type">
              <input
                required
                value={form.record_type || ''}
                onChange={e => setForm({
                  ...form,
                  record_type: e.target.value,
                })}
                placeholder="e.g. Financial Records"
              />
            </Field>

            <Field label="Retention years (0 = permanent)">
              <input
                required
                type="number"
                min="0"
                value={form.retention_years ?? 0}
                onChange={e => setForm({
                  ...form,
                  retention_years: e.target.value,
                })}
              />
            </Field>

            <Field label="Description">
              <textarea
                rows="3"
                value={form.description || ''}
                onChange={e => setForm({
                  ...form,
                  description: e.target.value,
                })}
                placeholder="Describe this retention category"
              />
            </Field>

            <div className="form-actions">
              <button
                type="button"
                className="secondary"
                onClick={() => setModal('')}
              >
                Cancel
              </button>

              <button className="primary" disabled={busy}>
                Save rule
              </button>
            </div>
          </form>
        </Modal>
      )}

      {/* RETRIEVAL REQUEST */}
      {modal === 'request' && requestFile && (
        <Modal
          title="Request archived document"
          onClose={() => {
            setModal('');
            setRequestFile(null);
          }}
        >
          <form className="form-grid" onSubmit={submitRetrieval}>
            <div className="request-file">
              <b>{requestFile.title}</b>

              <span>
                {requestFile.office} · {requestFile.box_code}
              </span>
            </div>

            <Field label="Reason for retrieval">
              <textarea
                rows="4"
                required
                value={requestReason}
                onChange={e => setRequestReason(e.target.value)}
                placeholder="Why does your office need this document?"
              />
            </Field>

            <div className="form-actions">
              <button
                type="button"
                className="secondary"
                onClick={() => setModal('')}
              >
                Cancel
              </button>

              <button className="primary">
                Submit request
              </button>
            </div>
          </form>
        </Modal>
      )}
    </div>
  );
}

// STAT CARD
function Stat({ label, value, icon, tone, detail }) {
  return (
    <div className="stat-card">
      <div className={`stat-icon ${tone}`}>{icon}</div>
      <div className="stat-label">{label}</div>
      <div className="stat-value">{value}</div>
      <div className="stat-detail">{detail}</div>
    </div>
  );
}

// FILE TABLE
function FileTable({
  rows,
  officer,
  readOnly = false,
  onEdit,
  onDelete,
  onRequest,
}) {
  if (!rows.length) {
    return <Empty text="No archived files found." />;
  }

  return (
    <div className="table-wrap">
      <table>
        <thead>
          <tr>
            <th>DOCUMENT</th>
            <th>YEAR</th>
            <th>OFFICE</th>
            <th>BOX / LOCATION</th>
            <th>RETENTION</th>
            <th>DISPOSAL REVIEW</th>
            <th>ACTIONS</th>
          </tr>
        </thead>

        <tbody>
          {rows.map(f => (
            <tr key={f.id}>
              <td>
                <div className="table-title">
                  <span className="file-symbol">▤</span>
                  <b>{f.title}</b>
                </div>
              </td>

              <td>{f.year}</td>
              <td>{f.office}</td>

              <td>
                <b>{f.box_code}</b>
                <small className="cell-sub">
                  {f.shelf_location}
                </small>
              </td>

              <td>
                {Number(f.retention_years) === 0
                  ? 'Permanent'
                  : `${f.retention_years} years`}
              </td>

              <td>
                {f.disposal_year ? (
                  <span className={`pill ${
                    Number(f.disposal_year) <= new Date().getFullYear()
                      ? 'warning'
                      : 'neutral'
                  }`}>
                    {f.disposal_year}
                  </span>
                ) : (
                  <span className="pill neutral">
                    Permanent
                  </span>
                )}
              </td>

              <td>
                <div className="table-actions">
                  {readOnly ? (
                    <span>—</span>
                  ) : officer ? (
                    <>
                      <button
                        className="action-link"
                        onClick={() => onEdit?.(f)}
                      >
                        Edit
                      </button>

                      <button
                        className="action-link danger-text"
                        onClick={() => onDelete?.(f)}
                      >
                        Delete
                      </button>
                    </>
                  ) : (
                    <button
                      className="action-link"
                      onClick={() => onRequest?.(f)}
                    >
                      Request
                    </button>
                  )}
                </div>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

// RETRIEVAL REQUEST TABLE
function RequestTable({ rows, officer, onStatus }) {
  if (!rows.length) {
    return <Empty text="No retrieval requests yet." />;
  }

  return (
    <div className="table-wrap">
      <table>
        <thead>
          <tr>
            <th>DOCUMENT</th>
            {officer && <th>REQUESTED BY</th>}
            <th>REASON</th>
            <th>DATE</th>
            <th>STATUS</th>
            {officer && <th>UPDATE</th>}
          </tr>
        </thead>

        <tbody>
          {rows.map(r => (
            <tr key={r.id}>
              <td>
                <b>{r.file_title}</b>
                <small className="cell-sub">
                  {r.office || r.file_office || ''}
                </small>
              </td>

              {officer && (
                <td>
                  {r.requester}
                  <small className="cell-sub">
                    {r.requester_office}
                  </small>
                </td>
              )}

              <td>{r.request_reason || '—'}</td>
              <td>{dateText(r.requested_at)}</td>

              <td>
                <span className={`pill ${
                  String(r.status).toLowerCase()
                }`}>
                  {r.status}
                </span>
              </td>

              {officer && (
                <td>
                  <select
                    className="status-select"
                    value={r.status}
                    onChange={e =>
                      onStatus(r.id, e.target.value)
                    }
                  >
                    <option>Pending</option>
                    <option>Approved</option>
                    <option>Rejected</option>
                    <option>Released</option>
                    <option>Returned</option>
                  </select>
                </td>
              )}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
