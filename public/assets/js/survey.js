(() => {
  'use strict';
  const DB_NAME = 'question-survey-offline';
  const STORE = 'requests';
  const openDb = () => new Promise((resolve, reject) => { const request = indexedDB.open(DB_NAME, 1); request.onupgradeneeded = () => request.result.createObjectStore(STORE, {keyPath:'id', autoIncrement:true}); request.onsuccess = () => resolve(request.result); request.onerror = () => reject(request.error); });
  const transaction = async (mode, callback) => { const db = await openDb(); return new Promise((resolve, reject) => { const tx = db.transaction(STORE, mode); const store = tx.objectStore(STORE); callback(store); tx.oncomplete = resolve; tx.onerror = () => reject(tx.error); }); };
  const queue = item => transaction('readwrite', store => store.add(item));
  const allQueued = async () => { const db = await openDb(); return new Promise((resolve, reject) => { const request = db.transaction(STORE).objectStore(STORE).getAll(); request.onsuccess = () => resolve(request.result); request.onerror = () => reject(request.error); }); };
  const removeQueued = id => transaction('readwrite', store => store.delete(id));
  const updateCount = async () => { const node = document.querySelector('[data-unsent]'); if (node) node.textContent = `未送信 ${(await allQueued()).length}件`; };
  const send = async item => { const response = await fetch(item.url, {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json'}, body:JSON.stringify(item.payload)}); if (!response.ok) { const data = await response.json().catch(()=>({})); throw Object.assign(new Error(data.message || Object.values(data.errors || {})[0]?.[0] || '送信できませんでした。'), {status:response.status}); } return response.json(); };
  const flush = async () => { if (!navigator.onLine) return; for (const item of await allQueued()) { try { await send(item); await removeQueued(item.id); } catch (error) { if (error.status && error.status < 500) await removeQueued(item.id); else break; } } await updateCount(); };
  const uuid = () => crypto.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(16).slice(2)}`;
  const survey = document.querySelector('[data-survey]');
  if (survey) {
    const token = survey.dataset.linkToken;
    const submissionKey = `survey-submission:${token}`;
    const deviceKey = localStorage.getItem('survey-device-key') || uuid()+uuid();
    localStorage.setItem('survey-device-key', deviceKey);
    const submissionId = sessionStorage.getItem(submissionKey) || uuid();
    sessionStorage.setItem(submissionKey, submissionId);
    const errorNode = survey.querySelector('[data-survey-error]');
    let sending = false;
    survey.querySelectorAll('[data-answer]').forEach(button => button.addEventListener('click', async () => {
      if (sending) return; sending = true; survey.querySelectorAll('[data-answer]').forEach(node => node.disabled = true);
      const payload = {client_submission_id:submissionId, device_key:deviceKey, response_id:survey.dataset.responseId || null, question_id:window.surveyConfig.questionId, option_id:button.dataset.optionId || null, numeric_value:button.dataset.numericValue || null, axis_one_value:button.dataset.axisOne || null, axis_two_value:button.dataset.axisTwo || null, skipped:button.dataset.skipped === '1'};
      const item = {url:survey.dataset.endpoint, payload};
      try { const result = await send(item); location.href = result.next_url; }
      catch (error) {
        if (!navigator.onLine || !error.status || error.status >= 500) { await queue(item); await updateCount(); location.href = window.surveyConfig.thanksUrl; return; }
        errorNode.textContent = error.message; errorNode.hidden = false; sending = false; survey.querySelectorAll('[data-answer]').forEach(node => node.disabled = false);
      }
    }));
    if (survey.dataset.secondary === '1') { const skip = survey.querySelector('[data-skipped="1"]'); const node = survey.querySelector('[data-timeout-count]'); if (skip) { let left = 15; const timeout = setInterval(() => { left -= 1; if (node) node.textContent = Math.max(0,left); if (left <= 0) { clearInterval(timeout); skip.click(); } }, 1000); survey.querySelectorAll('[data-answer]').forEach(button => button.addEventListener('click', () => clearInterval(timeout), {once:true})); } }
    updateCount(); flush();
  }
  const thanks = document.querySelector('[data-thanks]');
  if (thanks) {
    if (thanks.dataset.mode === 'shared') { let left = Number(thanks.dataset.seconds); const node = thanks.querySelector('[data-countdown]'); const timer = setInterval(() => { left -= 1; if (node) node.textContent = Math.max(0,left); if (left <= 0) { clearInterval(timer); sessionStorage.removeItem(`survey-submission:${thanks.dataset.token}`); location.replace(thanks.dataset.returnUrl); } }, 1000); }
    else localStorage.setItem(`survey-answered:${thanks.dataset.token}`, '1');
    flush();
  }
  addEventListener('online', flush);
  navigator.serviceWorker?.register('/sw.js').then(reg => reg.sync?.register('survey-sync')).catch(()=>{});
  navigator.serviceWorker?.addEventListener('message', event => { if (event.data?.type === 'flush-surveys') flush(); });
})();
