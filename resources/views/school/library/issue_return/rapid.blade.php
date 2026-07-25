@extends('adminlte::page')

@section('title', 'Library POS Terminal')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h3 class="font-weight-bold mb-0 text-primary"><i class="fas fa-desktop"></i> Library Point of Sale</h3>
    <div>
        <button type="button" class="btn btn-sm btn-info mr-2" data-toggle="modal" data-target="#setupGuideModal">
            <i class="fas fa-info-circle"></i> Hardware Setup
        </button>
        <a href="{{ route('school.library.issue-return.index') }}" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i> Exit POS</a>
    </div>
</div>
@stop

@section('content')
<style>
    .pos-container {
        display: flex;
        gap: 20px;
        align-items: stretch;
    }
    .pos-left {
        flex: 0 0 350px;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }
    .pos-right {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }
    
    .panel-box {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        border-top: 4px solid #4e73df;
        overflow: hidden;
    }
    
    /* Scanner Area */
    .scanner-area {
        padding: 30px;
        text-align: center;
        background: linear-gradient(to right, #f8f9fc, #fff);
    }
    .scanner-icon {
        font-size: 3rem;
        color: #4e73df;
        margin-bottom: 15px;
    }
    .barcode-input {
        font-size: 1.8rem;
        text-align: center;
        border: 2px solid #4e73df;
        border-radius: 8px;
        padding: 15px;
        width: 100%;
        background: #fff;
        font-weight: bold;
        letter-spacing: 2px;
    }
    .barcode-input:focus {
        outline: none;
        box-shadow: 0 0 0 4px rgba(78, 115, 223, 0.2);
    }
    .barcode-input:disabled {
        background: #e9ecef;
    }
    
    /* Member Profile Area */
    .member-profile {
        padding: 20px;
        text-align: center;
        border-bottom: 1px solid #eee;
    }
    .member-photo {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid #fff;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        margin-bottom: 15px;
    }
    .member-idle {
        padding: 50px 20px;
        text-align: center;
        color: #858796;
    }
    .member-idle i {
        font-size: 4rem;
        opacity: 0.2;
        margin-bottom: 15px;
    }
    
    /* Cart Area */
    .cart-header {
        background: #f8f9fc;
        padding: 15px 20px;
        font-weight: bold;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
    }
    .cart-body {
        padding: 0;
        min-height: 250px;
        max-height: 400px;
        overflow-y: auto;
    }
    
    .status-alert {
        padding: 15px;
        margin: 0;
        border-radius: 0;
        text-align: center;
        font-weight: bold;
        font-size: 1.1rem;
        display: none;
    }
</style>

<div class="pos-container">
    <!-- LEFT PANEL: Member Context -->
    <div class="pos-left">
        <div class="panel-box h-100 d-flex flex-column">
            
            <div id="member-idle" class="member-idle">
                <i class="fas fa-id-card"></i>
                <h5>No Active Member</h5>
                <p class="small">Scan a Student or Staff ID card to begin a session.</p>
            </div>
            
            <div id="member-active" style="display: none;">
                <div class="member-profile bg-primary text-white">
                    <img src="" id="m-photo" class="member-photo" alt="Photo">
                    <h4 id="m-name" class="font-weight-bold mb-1"></h4>
                    <p class="mb-0"><span id="m-role" class="badge badge-light text-primary"></span> <span id="m-detail"></span></p>
                    <button class="btn btn-sm btn-danger mt-3" onclick="resetSession()"><i class="fas fa-times"></i> End Session</button>
                </div>
                
                <div class="p-3">
                    <h6 class="font-weight-bold text-uppercase text-muted mb-2" style="font-size: 0.8rem;">Currently Borrowed Books</h6>
                    <div id="m-issues-list" style="max-height: 250px; overflow-y: auto;"></div>
                </div>
            </div>
            
        </div>
    </div>

    <!-- RIGHT PANEL: Scanner & Cart -->
    <div class="pos-right">
        
        <div class="panel-box">
            <div class="scanner-area">
                <div class="d-flex justify-content-between align-items-center mb-2 px-2">
                    <span class="badge badge-success" id="connection-status"><i class="fas fa-circle"></i> SYSTEM READY</span>
                    <span class="text-muted small" id="session-timer"></span>
                </div>
                <h4 id="instruction-text" class="text-primary font-weight-bold mb-3">1. Scan Member ID Card</h4>
                <input type="text" id="barcode-input" class="barcode-input" placeholder="SCAN BARCODE..." autocomplete="off" autofocus>
            </div>
            <div id="status-alert" class="status-alert alert"></div>
        </div>
        
        <div class="panel-box flex-grow-1 d-flex flex-column">
            <div class="cart-header">
                <span><i class="fas fa-shopping-cart"></i> Current Transaction</span>
                <span class="badge badge-primary" id="cart-count">0 items</span>
            </div>
            <div class="cart-body">
                <table class="table table-hover mb-0" id="cart-table">
                    <thead class="thead-light">
                        <tr>
                            <th>Book Title</th>
                            <th>Action</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody id="cart-items">
                        <tr><td colspan="3" class="text-center text-muted py-5">Cart is empty. Scan books to add them to this session.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center">
                <div class="text-left">
                    <span class="small text-muted d-block">Session Stats:</span>
                    <span class="badge badge-warning" id="stat-issued">0 Issued</span>
                    <span class="badge badge-success" id="stat-returned">0 Returned</span>
                </div>
                <div>
                    <button class="btn btn-outline-secondary font-weight-bold mr-2" onclick="resetSession()" id="btn-finish" disabled>
                        Finish Session
                    </button>
                    <button class="btn btn-success font-weight-bold" onclick="printReceipt()" id="btn-print" disabled>
                        <i class="fas fa-print"></i> Print Receipt
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Receipt Print Template (Hidden) -->
<div id="receipt-printable" style="display: none;">
    <div style="width: 300px; margin: 0 auto; font-family: 'Courier New', Courier, monospace; color: #000; padding: 20px; border: 1px solid #eee;">
        <div style="text-align: center; margin-bottom: 15px;">
            <h3 style="margin: 0; font-size: 18px;">{{ Auth::user()->school->name ?? 'SCHOOL LIBRARY' }}</h3>
            <p style="margin: 2px 0; font-size: 12px;">Library Transaction Receipt</p>
        </div>
        
        <p style="margin: 5px 0; font-size: 12px; border-top: 1px dashed #000; padding-top: 5px;">
            <strong>Date:</strong> {{ date('d M Y h:i A') }}<br>
            <strong>Member:</strong> <span id="receipt-name"></span><br>
            <strong>Role:</strong> <span id="receipt-role"></span>
        </p>
        
        <table style="width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 10px; border-top: 1px dashed #000; border-bottom: 1px dashed #000;">
            <thead>
                <tr>
                    <th style="text-align: left; padding: 5px 0;">Item</th>
                    <th style="text-align: right; padding: 5px 0;">Action</th>
                </tr>
            </thead>
            <tbody id="receipt-items"></tbody>
        </table>
        
        <div style="margin-top: 15px; font-size: 11px; text-align: center;">
            <p style="margin: 2px 0;">Total Items: <span id="receipt-total">0</span></p>
            <p style="margin: 10px 0 0 0; font-style: italic;">"A book is a dream that you hold in your hand."</p>
            <p style="margin: 5px 0; font-weight: bold;">PLEASE RETURN BOOKS ON TIME</p>
        </div>
    </div>
</div>

<!-- Setup Guide Modal -->
<div class="modal fade" id="setupGuideModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title"><i class="fas fa-info-circle"></i> Hardware Scanner Setup</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body p-4">
        <p>This POS terminal is designed for hardware barcode scanners.</p>
        <h6 class="font-weight-bold mt-3">Configuration:</h6>
        <ul>
            <li>Ensure the scanner is set to send an <code>ENTER</code> keystroke automatically after scanning a barcode (Carriage Return).</li>
        </ul>
        <h6 class="font-weight-bold mt-3">Usage:</h6>
        <ul>
            <li>You do not need to use the mouse. Keep the browser active, and the cursor will automatically lock into the input box.</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<script>
    let currentMode = 'member'; 
    let activeMemberId = null;
    let sessionCart = []; // Array of objects {title, action, time}

    const input = document.getElementById('barcode-input');
    const instructionText = document.getElementById('instruction-text');
    const statusAlert = document.getElementById('status-alert');
    
    // Member UI
    const elIdle = document.getElementById('member-idle');
    const elActive = document.getElementById('member-active');
    const elPhoto = document.getElementById('m-photo');
    const elName = document.getElementById('m-name');
    const elRole = document.getElementById('m-role');
    const elDetail = document.getElementById('m-detail');
    const elIssues = document.getElementById('m-issues-list');

    // Cart UI
    const cartItems = document.getElementById('cart-items');
    const cartCount = document.getElementById('cart-count');
    const btnPrint = document.getElementById('btn-print');

    // Keep focus
    document.addEventListener('click', function(e) {
        if(e.target.tagName !== 'BUTTON' && e.target.tagName !== 'A') {
            input.focus();
        }
    });

    input.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const barcode = input.value.trim();
            if(barcode) {
                processScan(barcode);
            }
        }
    });

    function processScan(barcode) {
        input.value = '';
        input.disabled = true;
        statusAlert.style.display = 'none';
        
        fetch('{{ route('school.library.issue-return.rapid.process') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                barcode: barcode,
                scan_type: currentMode,
                member_id: activeMemberId
            })
        })
        .then(response => response.json())
        .then(data => {
            input.disabled = false;
            input.focus();
            
            if (data.status === 'success') {
                playSound('success');
                
                if (currentMode === 'member') {
                    // Activate Member
                    activeMemberId = data.member.member_id;
                    elPhoto.src = data.member.photo;
                    elName.textContent = data.member.name;
                    elRole.textContent = data.member.role;
                    elDetail.textContent = data.member.detail;
                    
                    // Receipt Info
                    document.getElementById('receipt-name').textContent = data.member.name;
                    document.getElementById('receipt-role').textContent = data.member.role;
                    
                    // Render existing issues
                    renderExistingIssues(data.issues);
                    
                    elIdle.style.display = 'none';
                    elActive.style.display = 'block';
                    
                    currentMode = 'book';
                    instructionText.textContent = '2. Scan Book Barcodes';
                    instructionText.className = 'text-success font-weight-bold mb-3';
                    
                    showStatus('Member Locked. Ready to scan books.', 'alert-success');
                    
                    // Clear Cart
                    sessionCart = [];
                    renderCart();
                    
                } else if (currentMode === 'book') {
                    // Add to Cart
                    sessionCart.unshift({
                        title: data.book,
                        action: data.action, // 'issued' or 'returned'
                        time: new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit', second:'2-digit'})
                    });
                    renderCart();
                    showStatus(data.message, 'alert-success');
                }
            } else {
                playSound('error');
                showStatus(data.message || 'Error', 'alert-danger');
            }
        })
        .catch(error => {
            input.disabled = false;
            input.focus();
            playSound('error');
            showStatus('Network or Server Error', 'alert-danger');
        });
    }

    function renderExistingIssues(issues) {
        if(issues.length === 0) {
            elIssues.innerHTML = '<div class="alert alert-light text-center small text-muted">No books currently borrowed.</div>';
            return;
        }
        let html = '<ul class="list-group list-group-flush small text-left">';
        issues.forEach(i => {
            const badge = i.is_overdue ? '<span class="badge badge-danger">Overdue</span>' : '<span class="badge badge-info">Borrowed</span>';
            const dueText = i.is_overdue ? `<span class="text-danger font-weight-bold">Due: ${i.due_date}</span>` : `Due: ${i.due_date}`;
            html += `<li class="list-group-item px-2 py-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="text-truncate" style="max-width: 180px;">${i.title}</strong>
                            ${badge}
                        </div>
                        <div>${dueText}</div>
                     </li>`;
        });
        html += '</ul>';
        elIssues.innerHTML = html;
    }

    function renderCart() {
        const issued = sessionCart.filter(i => i.action === 'issued').length;
        const returned = sessionCart.filter(i => i.action === 'returned').length;
        
        document.getElementById('stat-issued').textContent = issued + ' Issued';
        document.getElementById('stat-returned').textContent = returned + ' Returned';
        cartCount.textContent = sessionCart.length + ' items';
        
        if (sessionCart.length === 0) {
            cartItems.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-5">Cart is empty. Scan books to add them to this session.</td></tr>';
            btnPrint.disabled = true;
            document.getElementById('btn-finish').disabled = true;
            return;
        }
        
        btnPrint.disabled = false;
        document.getElementById('btn-finish').disabled = false;
        let html = '';
        sessionCart.forEach(item => {
            const badge = item.action === 'issued' ? '<span class="badge badge-warning">Issued</span>' : '<span class="badge badge-success">Returned</span>';
            html += `<tr>
                        <td class="font-weight-bold">${item.title}</td>
                        <td>${badge}</td>
                        <td class="text-muted small">${item.time}</td>
                    </tr>`;
        });
        cartItems.innerHTML = html;
    }

    function printReceipt() {
        if(sessionCart.length === 0) return;
        
        let itemsHtml = '';
        sessionCart.forEach(item => {
            itemsHtml += `<tr>
                            <td style="padding: 5px 0; border-bottom: 1px solid #eee;">${item.title}</td>
                            <td style="text-align: right; padding: 5px 0; border-bottom: 1px solid #eee;">${item.action.toUpperCase()}</td>
                          </tr>`;
        });
        document.getElementById('receipt-items').innerHTML = htmlDecode(itemsHtml);
        document.getElementById('receipt-total').textContent = sessionCart.length;
        
        const printContent = document.getElementById('receipt-printable').innerHTML;
        const originalContent = document.body.innerHTML;
        
        document.body.innerHTML = printContent;
        window.print();
        document.body.innerHTML = originalContent;
        
        // After printing, reset session
        window.location.reload();
    }

    function htmlDecode(input) {
        var doc = new DOMParser().parseFromString(input, "text/html");
        return doc.documentElement.textContent;
    }

    function resetSession() {
        if(sessionCart.length > 0) {
            if(!confirm('Are you sure you want to finish this session without printing?')) return;
        }
        window.location.reload();
    }

    function showStatus(text, bgClass) {
        statusAlert.textContent = text;
        statusAlert.className = 'status-alert alert ' + bgClass;
        statusAlert.style.display = 'block';
        setTimeout(() => {
            statusAlert.style.display = 'none';
        }, 4000);
    }

    function playSound(type) {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();
        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);
        if(type === 'success') {
            oscillator.type = 'sine';
            oscillator.frequency.value = 800;
            gainNode.gain.setValueAtTime(0.1, audioCtx.currentTime);
            oscillator.start();
            oscillator.stop(audioCtx.currentTime + 0.1);
        } else {
            oscillator.type = 'square';
            oscillator.frequency.value = 150;
            gainNode.gain.setValueAtTime(0.1, audioCtx.currentTime);
            oscillator.start();
            oscillator.stop(audioCtx.currentTime + 0.3);
        }
    }

    $('#setupGuideModal').on('hidden.bs.modal', function () {
        input.focus();
    });
</script>
@stop
