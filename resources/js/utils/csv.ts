export type CsvColumn = {
  key: string;
  label: string;
  getValue?: (row: Record<string, any>) => string | number | null | undefined;
};

const escapeCsvValue = (value: unknown): string => {
  if (value === null || value === undefined) {
    return "";
  }
  let str = String(value);
  // Neutralise les formules Excel / Sheets (=, +, -, @)
  if (/^[=+\-@]/.test(str)) {
    str = `'${str}`;
  }
  if (/[",;\n\r]/.test(str)) {
    return `"${str.replace(/"/g, '""')}"`;
  }
  return str;
};

export const downloadCsv = (filename: string, columns: CsvColumn[], rows: Array<Record<string, any>>) => {
  const header = columns.map((c) => escapeCsvValue(c.label)).join(";");
  const body = rows
    .map((row) =>
      columns
        .map((column) => {
          const value = column.getValue ? column.getValue(row) : row[column.key];
          return escapeCsvValue(value);
        })
        .join(";")
    )
    .join("\n");

  const content = `\uFEFF${header}\n${body}`;
  const blob = new Blob([content], { type: "text/csv;charset=utf-8;" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = filename.endsWith(".csv") ? filename : `${filename}.csv`;
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  URL.revokeObjectURL(url);
};

export const yearOptions = (span = 5): number[] => {
  const current = new Date().getFullYear();
  return Array.from({ length: span }, (_, i) => current - i);
};
