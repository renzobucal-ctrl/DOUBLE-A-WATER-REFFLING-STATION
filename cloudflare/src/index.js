import mysql from "mysql2/promise";
import bcrypt from "bcryptjs";

const corsHeaders = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers": "Content-Type",
  "Access-Control-Allow-Methods": "GET,POST,OPTIONS",
};

function json(data, status = 200) {
  return new Response(JSON.stringify(data), {
    status,
    headers: { ...corsHeaders, "Content-Type": "application/json" },
  });
}

async function openDatabase(env) {
  if (env.MYSQL) {
    return mysql.createConnection({
      host: env.MYSQL.host,
      port: env.MYSQL.port,
      database: env.MYSQL.database,
      user: env.MYSQL.user,
      password: env.MYSQL.password,
    });
  }

  return mysql.createConnection({
    host: env.MYSQL_HOST,
    port: Number(env.MYSQL_PORT || 3306),
    database: env.MYSQL_DATABASE,
    user: env.MYSQL_USER,
    password: env.MYSQL_PASSWORD,
  });
}

async function login(request, env) {
  const body = await request.json();
  const username = String(body.username || "").trim();
  const password = String(body.password || "");

  if (!username || !password) {
    return json({ success: false, error: "Username and password are required." }, 400);
  }

  const connection = await openDatabase(env);
  try {
    if (
      env.ADMIN_USERNAME &&
      env.ADMIN_PASSWORD_HASH &&
      username === env.ADMIN_USERNAME &&
      await bcrypt.compare(password, env.ADMIN_PASSWORD_HASH)
    ) {
      return json({
        success: true,
        role: "admin",
        account: { name: env.ADMIN_USERNAME },
      });
    }

    const [staff] = await connection.execute(
      `SELECT staff_id, full_name, password_hash, assigned_to
       FROM staff_members
       WHERE username = ? AND is_active = 1
       LIMIT 1`,
      [username]
    );

    if (staff.length > 0) {
      if (!(await bcrypt.compare(password, staff[0].password_hash))) {
        return json({ success: false, error: "Wrong username or password." }, 401);
      }
      return json({
        success: true,
        role: "staff",
        account: { id: staff[0].staff_id, name: staff[0].full_name, role: staff[0].assigned_to },
      });
    }

    const [customer] = await connection.execute(
      `SELECT ca.customer_id, ca.password_hash, c.full_name
       FROM customer_accounts ca
       INNER JOIN customers c ON c.customer_id = ca.customer_id
       WHERE ca.username = ?
       LIMIT 1`,
      [username]
    );

    if (customer.length > 0) {
      if (!(await bcrypt.compare(password, customer[0].password_hash))) {
        return json({ success: false, error: "Wrong username or password." }, 401);
      }
      return json({
        success: true,
        role: "customer",
        account: { id: customer[0].customer_id, name: customer[0].full_name },
      });
    }

    return json({ success: false, error: "Wrong username or password." }, 401);
  } finally {
    await connection.end();
  }
}

export default {
  async fetch(request, env) {
    if (request.method === "OPTIONS") {
      return new Response(null, { status: 204, headers: corsHeaders });
    }

    const url = new URL(request.url);
    if (url.pathname === "/api/login" && request.method === "POST") {
      try {
        return await login(request, env);
      } catch (error) {
        console.error(error);
        return json({ success: false, error: "Database connection failed." }, 500);
      }
    }

    if (url.pathname === "/health") {
      return json({ success: true });
    }

    return new Response("Cloudflare Worker is running.", {
      status: 200,
      headers: { "Content-Type": "text/plain" },
    });
  },
};
