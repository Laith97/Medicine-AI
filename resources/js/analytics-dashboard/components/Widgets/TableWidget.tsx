import React from 'react';
import { Widget } from '../../types/dashboard';

interface TableWidgetProps {
  widget: Widget;
  isEditMode: boolean;
  onUpdate: (updates: Partial<Widget>) => void;
}

const TableWidget: React.FC<TableWidgetProps> = ({ widget, isEditMode, onUpdate }) => {
  const { title, data } = widget;
  const { labels = [], datasets = [], rows } = data || {};

  const columns: string[] = labels.length > 0
    ? labels.map((label: string) => String(label))
    : datasets.length > 0
      ? datasets.map((ds: any, idx: number) => ds.label || `Series ${idx + 1}`)
      : ['Column 1', 'Column 2', 'Column 3'];

  const tableRows: Array<Array<string | number>> = labels.length > 0
    ? labels.map((label: string, rowIdx: number) => [
        label,
        ...datasets.map((ds: any) => ds.data?.[rowIdx] ?? '-'),
      ])
    : Array.isArray(rows) && rows.length > 0
      ? rows
      : [columns.map(() => 'No data available')];

  if (isEditMode) {
    return (
      <div className="space-y-4">
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">
            Title
          </label>
          <input
            type="text"
            value={title}
            onChange={(e) => onUpdate({ title: e.target.value })}
            className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>
      </div>
    );
  }

  return (
    <div>
      <h3 className="text-lg font-semibold text-gray-900 mb-4">{title}</h3>
      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-gray-200">
          <thead className="bg-gray-50">
            <tr>
              {columns.map((column, idx) => (
                <th key={idx} className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  {column}
                </th>
              ))}
            </tr>
          </thead>
          <tbody className="bg-white divide-y divide-gray-200">
            {tableRows.map((row, rowIdx) => (
              <tr key={rowIdx}>
                {columns.map((_, colIdx) => (
                  <td key={colIdx} className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    {String(row[colIdx] ?? '-')}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
};

export default TableWidget;
