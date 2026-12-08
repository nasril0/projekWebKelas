@extends('layouts.app')

@section('title', 'Dashboard - Website Saya')

@section('content')
    <section class="content dashboard-section">

        <div class="card dashboard-card">

            <div class="dashboard-head">
                <div>
                    <span class="eyebrow">Dashboard</span>
                    <h1>Halo, {{ auth()->user()->name }}</h1>
                    <p>
                        Kelola file yang kamu unggah di sini. File disimpan pada
                        <strong>private storage</strong> dan hanya bisa diakses oleh pemiliknya.
                    </p>
                </div>

                <button type="button" class="button button-secondary" id="logoutBtn">Logout</button>
            </div>

            <div class="alert" id="alertBox" hidden></div>

            <form id="uploadForm" class="upload-form">
                <div class="form-group">
                    <label for="fileInput">Pilih file (JPG, PNG, atau PDF &middot; maks. 5 MB)</label>
                    <input type="file" id="fileInput" name="file" accept=".jpg,.jpeg,.png,.pdf" required>
                </div>

                <button type="submit" class="button" id="uploadBtn">Unggah File</button>
            </form>

            <div class="file-table-wrap">
                <table class="file-table">
                    <thead>
                        <tr>
                            <th>Nama File</th>
                            <th>Tipe</th>
                            <th>Ukuran</th>
                            <th>Diunggah</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="fileList">
                        <tr>
                            <td colspan="5" class="empty-row">Memuat file...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

    </section>
@endsection

@push('scripts')
    <script>
        const token = localStorage.getItem('jwt_token');
        const authHeaders = token ? { 'Authorization': `Bearer ${token}` } : {};
        const alertBox = document.getElementById('alertBox');
        const fileList = document.getElementById('fileList');
        const uploadForm = document.getElementById('uploadForm');
        const uploadBtn = document.getElementById('uploadBtn');

        function showAlert(message, type = 'success') {
            alertBox.textContent = message;
            alertBox.className = `alert alert-${type}`;
            alertBox.hidden = false;
        }

        function firstError(data) {
            if (data.errors) {
                const key = Object.keys(data.errors)[0];
                return data.errors[key][0];
            }
            return data.message || 'Terjadi kesalahan.';
        }

        async function loadFiles() {
            try {
                const response = await fetch('/api/files', {
                    headers: { 'Accept': 'application/json', ...authHeaders },
                });

                if (response.status === 401) {
                    localStorage.removeItem('jwt_token');
                    window.location.href = '/login';
                    return;
                }

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(firstError(data));
                }

                renderFiles(data.data);
            } catch (error) {
                showAlert(error.message, 'error');
            }
        }

        function renderFiles(files) {
            fileList.innerHTML = '';

            if (!files.length) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 5;
                cell.className = 'empty-row';
                cell.textContent = 'Belum ada file. Unggah file pertamamu!';
                row.appendChild(cell);
                fileList.appendChild(row);
                return;
            }

            files.forEach((file) => {
                const row = document.createElement('tr');

                const nameCell = document.createElement('td');
                nameCell.textContent = file.original_name;
                row.appendChild(nameCell);

                const typeCell = document.createElement('td');
                typeCell.textContent = file.mime_type;
                row.appendChild(typeCell);

                const sizeCell = document.createElement('td');
                sizeCell.textContent = file.size_human;
                row.appendChild(sizeCell);

                const dateCell = document.createElement('td');
                dateCell.textContent = file.created_at;
                row.appendChild(dateCell);

                const actionCell = document.createElement('td');
                actionCell.className = 'text-right';

                const downloadLink = document.createElement('a');
                downloadLink.href = file.download_url;
                downloadLink.className = 'table-action';
                downloadLink.textContent = 'Unduh';
                actionCell.appendChild(downloadLink);

                const deleteBtn = document.createElement('button');
                deleteBtn.type = 'button';
                deleteBtn.className = 'table-action danger';
                deleteBtn.textContent = 'Hapus';
                deleteBtn.addEventListener('click', () => deleteFile(file));
                actionCell.appendChild(deleteBtn);

                row.appendChild(actionCell);
                fileList.appendChild(row);
            });
        }

        async function deleteFile(file) {
            if (!confirm(`Hapus file "${file.original_name}"?`)) {
                return;
            }

            try {
                const response = await fetch(`/api/files/${file.id}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', ...authHeaders },
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(firstError(data));
                }

                showAlert(data.message);
                loadFiles();
            } catch (error) {
                showAlert(error.message, 'error');
            }
        }

        uploadForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            alertBox.hidden = true;

            const file = document.getElementById('fileInput').files[0];
            if (!file) {
                showAlert('Pilih file terlebih dahulu.', 'error');
                return;
            }

            uploadBtn.disabled = true;
            uploadBtn.textContent = 'Mengunggah...';

            const formData = new FormData();
            formData.append('file', file);

            try {
                const response = await fetch('/api/files', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', ...authHeaders },
                    body: formData,
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(firstError(data));
                }

                showAlert(data.message);
                uploadForm.reset();
                loadFiles();
            } catch (error) {
                showAlert(error.message, 'error');
            } finally {
                uploadBtn.disabled = false;
                uploadBtn.textContent = 'Unggah File';
            }
        });

        document.getElementById('logoutBtn').addEventListener('click', async () => {
            try {
                await fetch('/api/auth/logout', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', ...authHeaders },
                });
            } finally {
                localStorage.removeItem('jwt_token');
                window.location.href = '/';
            }
        });

        loadFiles();
    </script>
@endpush
