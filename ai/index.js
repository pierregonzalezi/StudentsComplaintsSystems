import express from "express";
import dotenv from "dotenv";
import { execFileSync } from "child_process";
import path from "path";
import { fileURLToPath } from "url";

dotenv.config();

const app = express();
app.use(express.json({ limit: "1mb" }));

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, "..");
const predictScript = path.join(projectRoot, "ml", "predict.py");

function runPythonPrediction(query) {
  const candidates = process.platform === "win32" ? ["python", "py"] : ["python3", "python"];
  let lastError = null;

  for (const cmd of candidates) {
    try {
      const output = execFileSync(cmd, [predictScript, "--text", query], {
        encoding: "utf8",
        cwd: projectRoot,
        timeout: 15000,
        maxBuffer: 1024 * 1024,
      });
      return JSON.parse(output.trim());
    } catch (error) {
      lastError = error;
      continue;
    }
  }

  const message = lastError && lastError.message ? lastError.message : "Prediction failed";
  throw new Error(message);
}

app.get("/health", (_req, res) => {
  res.json({ status: "ok" });
});

app.post(["/", "/predict"], (req, res) => {
  const query = String(req.body?.query ?? "").trim();

  if (!query) {
    return res.status(400).json({ error: "query is required" });
  }

  try {
    const result = runPythonPrediction(query);
    return res.json(result);
  } catch (error) {
    console.error("Classification error:", error);
    return res.status(500).json({
      error: "Could not classify the complaint.",
      details: error.message,
    });
  }
});

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Complaint classifier API running on port ${PORT}`);
});
