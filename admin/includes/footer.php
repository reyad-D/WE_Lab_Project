  </div><!-- /.admin-content -->
</div><!-- /.admin-main -->
</div><!-- /.admin-layout -->

<div class="admin-toast" id="adminToast"></div>

<script>
function adminToast(msg, type = 'success') {
  const t = document.getElementById('adminToast');
  t.className = `admin-toast ${type}`;
  t.innerHTML = (type==='success'?'✅':type==='error'?'❌':'⚠') + ' ' + msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 3500);
}

// Confirm delete
function confirmDelete(url, name) {
  document.getElementById('deleteModalName').textContent = name || 'this record';
  document.getElementById('deleteConfirmBtn').onclick = () => window.location.href = url;
  document.getElementById('deleteModal').classList.add('open');
}
function closeDeleteModal() {
  document.getElementById('deleteModal').classList.remove('open');
}

// Table search filter
function initTableSearch(inputId, tableId) {
  const inp = document.getElementById(inputId);
  if (!inp) return;
  inp.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#' + tableId + ' tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

// Auto-hide alerts
document.querySelectorAll('.alert').forEach(a => {
  setTimeout(() => { a.style.opacity='0'; a.style.transition='opacity 0.5s'; setTimeout(()=>a.remove(),500); }, 5000);
});
</script>

<!-- GLOBAL DELETE CONFIRM MODAL -->
<div class="modal-overlay-admin" id="deleteModal">
  <div class="modal-admin" style="max-width:400px;">
    <div class="modal-admin-header">
      <span class="modal-admin-title">⚠ Confirm Delete</span>
      <button class="modal-admin-close" onclick="closeDeleteModal()">✕</button>
    </div>
    <div class="modal-admin-body">
      <p style="font-size:0.9rem;color:var(--gray-600);">
        Are you sure you want to delete <strong id="deleteModalName"></strong>?<br>
        <span style="font-size:0.82rem;color:var(--red);">This action cannot be undone.</span>
      </p>
    </div>
    <div class="modal-admin-footer">
      <button class="btn-admin btn-outline-admin" onclick="closeDeleteModal()">Cancel</button>
      <button class="btn-admin btn-danger" id="deleteConfirmBtn">Delete</button>
    </div>
  </div>
</div>

</body>
</html>
