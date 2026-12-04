(() => {
  'use strict';

  const DB_NAME = 'question-survey-offline';
  const STORE = 'requests';
  const openDb = () => new Promise((resolve, reject) => {
    const request = indexedDB.open(DB_NAME, 1);
    request.onupgradeneeded = () => request.result.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true });
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
  });
  const transaction = async (mode, callback) => {
    const db = await openDb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction(STORE, mode);
      callback(tx.objectStore(STORE));
      tx.oncomplete = resolve;
      tx.onerror = () => reject(tx.error);
    });
  };
  const queue = item => transaction('readwrite', store => store.add(item));
  const allQueued = async () => {
    const db = await openDb();
    return new Promise((resolve, reject) => {
      const request = db.transaction(STORE).objectStore(STORE).getAll();
      request.onsuccess = () => resolve(request.result);
      request.onerror = () => reject(request.error);
    });
  };
  const removeQueued = id => transaction('readwrite', store => store.delete(id));
  const updateCount = async () => {
    const nodes = document.querySelectorAll('[data-unsent]');
    if (!nodes.length) return;
    const count = (await allQueued()).length;
    nodes.forEach(node => {
      node.textContent = count > 0 ? `未送信 ${count}件・通信待ち` : '未送信 0件';
      node.classList.toggle('waiting', count > 0);
    });
  };
  const send = async item => {
    const response = await fetch(item.url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(item.payload),
    });
    if (!response.ok) {
      const data = await response.json().catch(() => ({}));
      throw Object.assign(new Error(data.message || Object.values(data.errors || {})[0]?.[0] || '送信できませんでした。'), { status: response.status });
    }
    return response.json();
  };
  const flush = async () => {
    if (!navigator.onLine) return;
    for (const item of await allQueued()) {
      try {
        await send(item);
        await removeQueued(item.id);
      } catch (error) {
        if (error.status && error.status < 500) await removeQueued(item.id);
        else break;
      }
    }
    await updateCount();
  };
  const uuid = () => crypto.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(16).slice(2)}`;

  const updateOfflineReadiness = (state) => {
    const indicator = document.querySelector('[data-offline-readiness]');
    const text = indicator?.querySelector('[data-offline-readiness-text]');
    if (!indicator || !text) return;

    indicator.classList.remove('is-preparing', 'is-ready', 'is-unavailable');
    indicator.classList.add(`is-${state}`);
    text.textContent = indicator.dataset[`${state}Label`];
  };

  const waitForServiceWorkerActivation = worker => new Promise((resolve, reject) => {
    if (!worker || worker.state === 'activated') {
      resolve();
      return;
    }

    const timeout = setTimeout(() => reject(new Error('Service worker activation timed out.')), 15000);
    worker.addEventListener('statechange', () => {
      if (worker.state === 'activated') {
        clearTimeout(timeout);
        resolve();
      } else if (worker.state === 'redundant') {
        clearTimeout(timeout);
        reject(new Error('Service worker activation failed.'));
      }
    });
  });

  const prepareOfflineUse = async () => {
    if (!document.querySelector('[data-offline-readiness]')) return;
    if (!('serviceWorker' in navigator)) {
      updateOfflineReadiness('unavailable');
      return;
    }

    updateOfflineReadiness('preparing');

    try {
      const registration = await navigator.serviceWorker.register('/sw.js');
      await waitForServiceWorkerActivation(registration.installing || registration.waiting);
      const readyRegistration = await navigator.serviceWorker.ready;
      const worker = readyRegistration.active;
      if (!worker) throw new Error('Service worker is unavailable.');

      const result = await new Promise((resolve, reject) => {
        const channel = new MessageChannel();
        const timeout = setTimeout(() => reject(new Error('Offline preparation timed out.')), 15000);
        channel.port1.onmessage = event => {
          clearTimeout(timeout);
          resolve(event.data);
        };
        worker.postMessage({ type: 'prepare-offline', urls: window.surveyConfig.offlineUrls || [] }, [channel.port2]);
      });

      updateOfflineReadiness(result?.ok ? 'ready' : 'unavailable');
    } catch {
      updateOfflineReadiness('unavailable');
    }
  };

  const survey = document.querySelector('[data-survey]');
  if (survey) {
    const token = survey.dataset.linkToken;
    const submissionKey = `survey-submission:${token}`;
    if (survey.dataset.mode === 'personal' && localStorage.getItem(`survey-answered:${token}`)) {
      location.replace(window.surveyConfig.closedUrl);
      return;
    }

    const deviceKey = localStorage.getItem('survey-device-key') || uuid() + uuid();
    localStorage.setItem('survey-device-key', deviceKey);
    const submissionId = sessionStorage.getItem(submissionKey) || uuid();
    sessionStorage.setItem(submissionKey, submissionId);
    const errorNode = survey.querySelector('[data-survey-error]');
    const answerButtons = [...survey.querySelectorAll('[data-answer]')];
    const isSecondary = survey.dataset.secondary === '1';
    let sending = false;
    let timeout;

    if (isSecondary) {
      answerButtons.forEach(button => { button.disabled = true; });
      setTimeout(() => {
        if (!sending) answerButtons.forEach(button => { button.disabled = false; });
      }, 1000);
    } else if (window.surveyConfig.secondaryUrl && navigator.onLine) {
      fetch(window.surveyConfig.secondaryUrl, { credentials: 'same-origin' }).catch(() => {});
    }

    answerButtons.forEach(button => button.addEventListener('click', async () => {
      if (sending || button.disabled) return;
      sending = true;
      clearInterval(timeout);
      answerButtons.forEach(node => { node.disabled = true; });
      const payload = {
        client_submission_id: submissionId,
        device_key: deviceKey,
        response_id: survey.dataset.responseId || null,
        question_id: window.surveyConfig.questionId,
        option_id: button.dataset.optionId || null,
        numeric_value: button.dataset.numericValue || null,
        axis_one_value: button.dataset.axisOne || null,
        axis_two_value: button.dataset.axisTwo || null,
        skipped: button.dataset.skipped === '1',
        answered_at: new Date().toISOString(),
      };
      const item = { url: survey.dataset.endpoint, payload };
      try {
        const result = await send(item);
        location.href = result.next_url;
      } catch (error) {
        if (!navigator.onLine || !error.status || error.status >= 500) {
          await queue(item);
          await updateCount();
          location.href = !isSecondary && window.surveyConfig.secondaryUrl
            ? window.surveyConfig.secondaryUrl
            : window.surveyConfig.thanksUrl;
          return;
        }
        errorNode.textContent = error.message;
        errorNode.hidden = false;
        sending = false;
        answerButtons.forEach(node => { node.disabled = false; });
      }
    }));

    if (isSecondary && survey.dataset.mode === 'shared') {
      const node = survey.querySelector('[data-timeout-count]');
      let left = 10;
      timeout = setInterval(() => {
        left -= 1;
        if (node) node.textContent = Math.max(0, left);
        if (left <= 0) {
          clearInterval(timeout);
          sessionStorage.removeItem(submissionKey);
          location.replace(window.surveyConfig.returnUrl);
        }
      }, 1000);
    }

    const reloadDelay = Math.min(60000, Math.max(1000, Date.parse(survey.dataset.endsAt) - Date.now() + 500));
    setTimeout(() => { if (!sending) location.reload(); }, reloadDelay);
    updateCount();
    flush();
    prepareOfflineUse();
  }

  const thanks = document.querySelector('[data-thanks]');
  if (thanks) {
    if (thanks.dataset.mode === 'shared') {
      let left = Number(thanks.dataset.seconds);
      const node = thanks.querySelector('[data-countdown]');
      const timer = setInterval(() => {
        left -= 1;
        if (node) node.textContent = Math.max(0, left);
        if (left <= 0) {
          clearInterval(timer);
          sessionStorage.removeItem(`survey-submission:${thanks.dataset.token}`);
          location.replace(thanks.dataset.returnUrl);
        }
      }, 1000);
    } else {
      localStorage.setItem(`survey-answered:${thanks.dataset.token}`, '1');
    }
    updateCount();
    flush();
  }

  const closed = document.querySelector('[data-closed]');
  if (closed) {
    updateCount();
    flush();
    if (closed.dataset.permanent !== '1') setTimeout(() => location.replace(closed.dataset.refreshUrl), 60000);
  }

  addEventListener('online', flush);
  navigator.serviceWorker?.register('/sw.js').then(registration => registration.sync?.register('survey-sync')).catch(() => {});
  navigator.serviceWorker?.addEventListener('message', event => {
    if (event.data?.type === 'flush-surveys') flush();
  });
})();
