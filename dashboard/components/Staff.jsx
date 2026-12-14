import {useEffect, useState} from 'react';

export default function Staff({csrf}) {
  const [users, setUsers] = useState([]);
  const [editing, setEditing] = useState(null);
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);
  async function load() {
    const response = await fetch('/admin/staff', {headers:{Accept:'application/json'}});
    if (!response.ok) throw Error((await response.json()).message || 'Staff could not be loaded.');
    setUsers(await response.json());
  }
  useEffect(() => {load().catch(error => setMessage(error.message));}, []);
  async function save(event) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(event.currentTarget));
    setBusy(true);
    setMessage('');
    try {
      const response = await fetch('/admin/staff' + (editing.id ? '/' + editing.id : ''), {
        method:editing.id ? 'PATCH' : 'POST',
        headers:{Accept:'application/json', 'Content-Type':'application/json', 'X-CSRF-TOKEN':csrf},
        body:JSON.stringify({...values, active:values.active === '1'})
      });
      const data = await response.json();
      if (!response.ok) throw Error(Object.values(data.errors || {}).flat().join(' ') || data.message);
      setMessage(data.message);
      setEditing(null);
      await load();
    } catch (error) {setMessage(error.message);} finally {setBusy(false);}
  }
  return <section className="ops-module">
    <button onClick={() => setEditing({})}>Add staff</button>
    <p>Owners manage staff and settings. Managers handle store operations. Viewers have read-only access.</p>
    {message && <p role="status">{message}</p>}
    {users.map(user => <div className="ops-record" key={user.id}>
      <strong>{user.name}<small>{user.email}</small></strong>
      <span>{user.role} · {user.active ? 'Active' : 'Disabled'}</span>
      <button onClick={() => setEditing(user)}>Edit</button>
    </div>)}
    {editing && <form key={editing.id || 'new'} onSubmit={save}>
      <label>Name<input name="name" defaultValue={editing.name} required maxLength={120}/></label>
      <label>Email<input type="email" name="email" defaultValue={editing.email} required/></label>
      <label>{editing.id ? 'New password (leave blank to keep current)' : 'Password'}
        <input type="password" name="password" minLength={12} required={!editing.id} autoComplete="new-password"/>
      </label>
      <label>Role<select name="role" defaultValue={editing.role || 'manager'}>
        <option value="manager">Manager</option><option value="viewer">Viewer</option><option value="owner">Owner</option>
      </select></label>
      <label>Access<select name="active" defaultValue={editing.active === 0 ? '0' : '1'}>
        <option value="1">Active</option><option value="0">Disabled</option>
      </select></label>
      <button disabled={busy}>Save staff</button>
      <button type="button" onClick={() => setEditing(null)}>Cancel</button>
    </form>}
  </section>;
}
