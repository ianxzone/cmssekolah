# Panduan Koneksi MCP Server (`sdit`) ke Semua AI

Endpoint Remote MCP (Streamable HTTP / JSON-RPC 2.0):
- **URL:** `https://domain-sekolah.sch.id/mcp` (lokal Laragon: `http://sdit.test/mcp`)
- **Auth Header:** `Authorization: Bearer <MCP_TOKEN>`

Buat token per user/bot dari menu **Superadmin -> Token MCP AI** (`/admin/mcp-tokens`) atau CLI:
```bash
php artisan mcp:token "Claude Kepsek" --user=1
php artisan mcp:token "Grok Bot CS" --scopes=public_read
```

---

## 1. Claude / Cursor / Antigravity / Gemini CLI (Native MCP)

Tambahkan ke konfigurasi MCP client (`mcpServers`):

```json
{
  "mcpServers": {
    "sdit-cms": {
      "url": "https://domain-sekolah.sch.id/mcp",
      "headers": {
        "Authorization": "Bearer mcp_GANTI_DENGAN_TOKEN_ANDA"
      }
    }
  }
}
```

---

## 2. ChatGPT / OpenAI Responses API (Remote MCP)

Pada OpenAI Responses API, arahkan `tools` ke Remote MCP server:

```json
{
  "model": "gpt-4.1",
  "tools": [
    {
      "type": "mcp",
      "server_label": "sdit_cms",
      "server_url": "https://domain-sekolah.sch.id/mcp",
      "headers": {
        "Authorization": "Bearer mcp_GANTI_DENGAN_TOKEN_ANDA"
      }
    }
  ]
}
```

---

## 3. Grok Bot (xAI API / Telegram / WhatsApp Bridge)

Grok API (`https://api.x.ai/v1/chat/completions`) memakai format **OpenAI-compatible Function Calling**.
Alur bridge-nya hanya ~30 baris:
1. Saat bot start, panggil `POST /mcp` dengan `method: "tools/list"` -> konversi `inputSchema` menjadi `tools` array untuk Grok.
2. Saat Grok membalas `tool_calls`, teruskan ke `POST /mcp` dengan `method: "tools/call"` -> kembalikan hasilnya ke Grok sebagai `role: "tool"`.

Contoh snippet Node.js (untuk Grok Bot / WA / Telegram):

```js
const MCP_URL = "https://domain-sekolah.sch.id/mcp";
const MCP_TOKEN = process.env.SDIT_MCP_TOKEN;
const XAI_API_KEY = process.env.XAI_API_KEY;

async function mcpCall(method, params = {}) {
  const res = await fetch(MCP_URL, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "Authorization": `Bearer ${MCP_TOKEN}`,
    },
    body: JSON.stringify({ jsonrpc: "2.0", id: Date.now(), method, params }),
  });
  const data = await res.json();
  return data.result;
}

export async function askGrokWithSchoolMcp(userMessage) {
  const { tools: mcpTools } = await mcpCall("tools/list");
  const grokTools = mcpTools.map((t) => ({
    type: "function",
    function: { name: t.name, description: t.description, parameters: t.inputSchema },
  }));

  const messages = [{ role: "user", content: userMessage }];

  const first = await fetch("https://api.x.ai/v1/chat/completions", {
    method: "POST",
    headers: { "Content-Type": "application/json", "Authorization": `Bearer ${XAI_API_KEY}` },
    body: JSON.stringify({ model: "grok-3", messages, tools: grokTools }),
  }).then((r) => r.json());

  const msg = first.choices[0].message;
  if (!msg.tool_calls?.length) return msg.content;

  messages.push(msg);
  for (const tc of msg.tool_calls) {
    const args = JSON.parse(tc.function.arguments || "{}");
    const toolRes = await mcpCall("tools/call", { name: tc.function.name, arguments: args });
    messages.push({ role: "tool", tool_call_id: tc.id, content: toolRes.content[0].text });
  }

  const final = await fetch("https://api.x.ai/v1/chat/completions", {
    method: "POST",
    headers: { "Content-Type": "application/json", "Authorization": `Bearer ${XAI_API_KEY}` },
    body: JSON.stringify({ model: "grok-3", messages, tools: grokTools }),
  }).then((r) => r.json());

  return final.choices[0].message.content;
}
```
