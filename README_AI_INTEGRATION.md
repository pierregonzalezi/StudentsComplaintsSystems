# AI Complaint Classification Integration

This package adds a 5-class complaint classifier and urgency detector to the existing PHP complaint system.

## Folder structure

- `ml/` — training and prediction scripts
  - `train_models.py`
  - `predict.py`
  - `requirements.txt`
- `models/` — generated trained model files
  - `category_model.joblib`
  - `urgency_model.joblib`
  - `model_metadata.json`
- `data/` — training dataset
  - `training_complaints_5class.csv`
- `database/` — SQL migration for AI-ready columns and logs
  - `ai_schema.sql`

## How it connects

1. PHP `includes/helpers.php` calls the local API on `http://127.0.0.1:3000`.
2. `ai/index.js` receives the complaint text.
3. `ai/index.js` runs `ml/predict.py`.
4. `predict.py` loads the saved `.joblib` models and returns:
   - `category`
   - `urgency`
   - `confidence`
   - `category_confidence`
   - `urgency_confidence`
   - `model_version`

## Training

Run this once after installing Python dependencies:

```bash
python ml/train_models.py
```

## API

Start the classifier server:

```bash
cd ai
npm install
npm start
```

## Notes

The 5 classes used by the model are:

- Finance
- Academics and Research
- Hostel and Restaurant
- ICT
- Facilities and Maintenance

If you want to add more complaint data later, append rows to `data/training_complaints_5class.csv` and retrain.
