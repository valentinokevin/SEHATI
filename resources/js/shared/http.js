// Same-origin only; never expose device tokens or Neon credentials in browser.
export async function apiFetch(path, {method='GET',body, ...options} = {}) {
  if (!path.startsWith('/api/v1/') || path.startsWith('//')) throw new Error('Invalid API path');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  const response = await fetch(path, {...options, method, credentials:'same-origin', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf ?? ''}, ...(body === undefined ? {} : {body:JSON.stringify(body)})});
  const data = await response.json().catch(()=>({message:'Respons server tidak valid.'}));
  if (!response.ok) { const error=new Error(data.message || `HTTP ${response.status}`); error.status=response.status; error.data=data; throw error; }
  return data;
}
